<?php

namespace App\Models;

use App\Models\Concerns\BelongsToStore;
use App\Domain\Payments\ShamCashCurrency;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['name', 'description', 'is_active'])]
#[Hidden(['qr_path'])]
class PaymentMethod extends Model
{
    use BelongsToStore;
    use SoftDeletes;

    public const SHAM_CASH = 'sham_cash';

    public const CASH = 'cash';

    public const VISA_TEST = 'visa_test';

    protected function supportedCurrencies(): Attribute
    {
        return Attribute::get(fn () => $this->code === self::SHAM_CASH ? ShamCashCurrency::SUPPORTED : null);
    }

    public function scopeAvailableAtCheckout(Builder $query): Builder
    {
        return $query->where('is_active', true)->where(function (Builder $query) {
            $query->whereNull('code')
                ->orWhere('code', self::CASH)
                ->orWhere(fn (Builder $query) => $query
                    ->where('code', self::SHAM_CASH)
                    ->whereNotNull('qr_path'));
        });
    }

    public function isCash(): bool
    {
        return $this->code === self::CASH || ($this->code === null && strtolower($this->name) === self::CASH);
    }

    public function payment()
    {
        return $this->hasMany(Payment::class, 'payment_method_id');
    }
}
