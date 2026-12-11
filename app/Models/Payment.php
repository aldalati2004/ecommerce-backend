<?php

namespace App\Models;

use App\Domain\Payments\ShamCashCurrency;
use App\Models\Concerns\BelongsToBranch;
use App\Models\Concerns\BelongsToStore;
use App\Support\StoreContext;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'sale_order_id', 'payment_method_id', 'payment_method_name', 'payment_method_code',
    'amount', 'status', 'paid_at', 'currency_code', 'exchange_rate', 'amount_usd',
    'sham_cash_qr_path', 'merchant_reference',
])]
#[Hidden(['sham_cash_qr_path', 'provider_transaction_id', 'payment_method_name', 'payment_method_code', 'underpaid_amount'])]
class Payment extends Model
{
    use BelongsToBranch;
    use BelongsToStore;
    use SoftDeletes;

    public static function confirmedShamCashReferenceExists(string $reference): bool
    {
        return static::withTrashed()->withoutGlobalScopes(['store', 'branch'])
            ->whereRaw('UPPER(provider_transaction_id) = ?', [$reference])->exists();
    }

    public function isShamCash(): bool
    {
        return $this->sham_cash_qr_path !== null
            || $this->payment_method_code === PaymentMethod::SHAM_CASH
            || ($this->payment_method_name === null
                && $this->paymentMethod()->withTrashed()->value('code') === PaymentMethod::SHAM_CASH);
    }

    public function isCash(): bool
    {
        return $this->payment_method_name !== null
            ? $this->payment_method_code === PaymentMethod::CASH
                || ($this->payment_method_code === null && strtolower($this->payment_method_name) === PaymentMethod::CASH)
            : (bool) $this->paymentMethod()->withTrashed()->first()?->isCash();
    }

    public function recordedMethodCode(): ?string
    {
        return $this->payment_method_name !== null
            ? $this->payment_method_code
            : $this->paymentMethod()->withTrashed()->value('code');
    }

    public function scopeCollectableAtCashier(Builder $query): Builder
    {
        $cashCodes = [PaymentMethod::CASH, PaymentMethod::SHAM_CASH];

        return $query->where(fn (Builder $methods) => $methods
            ->whereIn('payment_method_code', $cashCodes)
            ->orWhereNotNull('sham_cash_qr_path')
            ->orWhere(fn (Builder $cash) => $cash->whereNull('payment_method_code')
                ->whereRaw('LOWER(payment_method_name) = ?', [PaymentMethod::CASH]))
            ->orWhere(fn (Builder $legacy) => $legacy->whereNull('payment_method_name')
                ->whereHas('paymentMethod', fn (Builder $method) => $method->withTrashed()->where(
                    fn (Builder $type) => $type->whereIn('code', $cashCodes)
                        ->orWhere(fn (Builder $cash) => $cash->whereNull('code')
                            ->whereRaw('LOWER(name) = ?', [PaymentMethod::CASH])),
                ))));
    }

    public function scopeAwaitingVerification(Builder $query): Builder
    {
        return $query->whereIn('status', ['pending', 'failed'])
            ->whereNotNull('transfer_reference')
            ->where(fn (Builder $payment) => $payment->whereNotNull('merchant_reference')->orWhereNotNull('sham_cash_qr_path'))
            ->whereDoesntHave('latestShamCashReview', fn (Builder $review) => $review->where('reason', '!=', 'matched'));
    }

    public function shamCashStatus(): string
    {
        return match ($this->status) {
            'pending', 'failed' => match (true) {
                $this->latestShamCashReview?->reason === 'underpaid' => 'underpaid',
                $this->shamCashIssue() !== null => 'awaiting_review',
                $this->transfer_reference === null => 'awaiting_payment',
                default => 'awaiting_verification',
            },
            default => $this->status,
        };
    }

    public function shamCashIssue(): ?ShamCashReview
    {
        $review = $this->latestShamCashReview;

        return $review?->reason === 'matched' ? null : $review;
    }

    public function shamCashReviews()
    {
        return $this->hasMany(ShamCashReview::class);
    }

    public function latestShamCashReview()
    {
        return $this->hasOne(ShamCashReview::class)->withoutGlobalScope('store')->latestOfMany();
    }

    public function shamCashQrPath(): ?string
    {
        return $this->sham_cash_qr_path
            ?? $this->paymentMethod()->withTrashed()->value('qr_path');
    }

    public function shamCashDetails(): array
    {
        $currency = $this->saleOrder->currency_code;
        $issue = $this->shamCashIssue();
        $qrPath = $issue === null && ($this->status === 'paid' || ShamCashCurrency::supports($currency))
            ? $this->shamCashQrPath()
            : null;

        $qrParameters = ['order' => $this->sale_order_id];
        $store = StoreContext::current();
        if ($store && $store->slug !== Store::DEFAULT_SLUG) {
            $qrParameters['store'] = $store->slug;
        }
        $branch = StoreContext::branch();
        if ($branch && $branch->slug !== StoreBranch::DEFAULT_SLUG) {
            $qrParameters['branch'] = $branch->slug;
        }

        return [
            'payment_id' => $this->id,
            'merchant_reference' => $this->merchant_reference,
            'transfer_reference' => $this->transfer_reference,
            'qr_image_url' => $qrPath
                ? route('sham-cash.qr', $qrParameters)
                : null,
            'amount' => $this->saleOrder->payableAmount(),
            'currency_code' => $currency,
            'verification_status' => $this->shamCashStatus(),
            'review' => $issue?->details(),
            'underpayment' => $issue?->reason === 'underpaid' ? $issue->details() : null,
        ];
    }

    public function paymentMethod()
    {
        return $this->belongsTo(PaymentMethod::class, 'payment_method_id');
    }

    public function saleOrder()
    {
        return $this->belongsTo(SaleOrders::class, 'sale_order_id');
    }
}
