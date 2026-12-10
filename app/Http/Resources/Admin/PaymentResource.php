<?php

namespace App\Http\Resources\Admin;

use App\Models\SaleOrderItem;
use App\Models\ShamCashReview;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $isShamCash = $this->merchant_reference !== null || $this->sham_cash_qr_path !== null;
        $issue = $isShamCash ? $this->shamCashIssue() : null;

        return [
            'id' => $this->id,
            'payment id' => $this->id,
            'sale_order_id' => $this->sale_order_id,
            'store_id' => $this->store_id,
            'branch_id' => $this->branch_id,
            'collected_by' => $this->collected_by,

            'sale_order' => $this->whenLoaded('saleOrder', function ($saleOrder) {
                return [
                    'sale_order id' => $saleOrder->id,
                    'user_id' => $saleOrder->user_id,
                    'name user ' => trim(($saleOrder->user->f_name ?? '').' '.($saleOrder->user->l_name ?? '')),
                    'total_amount' => $saleOrder->total,
                    'status' => $saleOrder->status,
                    'items' => $this->when(
                        $saleOrder->relationLoaded('sale_order_items'),
                        fn () => $saleOrder->sale_order_items->map(function (SaleOrderItem $item) use ($saleOrder) {
                            $currency = $item->currency_code ?? $saleOrder->currency_code;

                            return [
                                'product_name' => $item->product_name,
                                'sku' => $item->sku,
                                'quantity' => $item->quantity,
                                'unit_price_usd' => $item->unit_price,
                                'unit_price_at_checkout' => $item->unit_price_local ?? ($currency === 'USD' ? $item->unit_price : null),
                                'currency_code' => $currency,
                            ];
                        }),
                    ),
                ];
            }),

            'payment_method' => [
                'id' => $this->payment_method_id,
                'name' => $this->payment_method_name ?? $this->whenLoaded('paymentMethod', fn ($method) => $method->name, null),
                'code' => $this->payment_method_name !== null
                    ? $this->payment_method_code
                    : $this->whenLoaded('paymentMethod', fn ($method) => $method->code, null),
            ],

            'amount' => $this->amount,
            'amount_usd' => $this->amount_usd,
            'exchange_rate' => $this->exchange_rate,
            'total_amount' => $this->amount,
            'status' => $this->status,
            'Payment_status' => $this->status,
            'created_at' => $this->created_at,
            'paid_at' => $this->paid_at,
            'currency_code' => $this->currency_code,
            'transfer_reference' => $this->when($this->transfer_reference !== null, $this->transfer_reference),
            'required_amount' => $this->when($isShamCash, fn () => $this->saleOrder?->payableAmount() ?? (string) $this->amount),
            'required_currency' => $this->when($isShamCash, fn () => $this->saleOrder?->currency_code ?? $this->currency_code),
            'verification_status' => $this->when($isShamCash, fn () => $this->shamCashStatus()),
            'review' => $this->when($issue !== null, fn () => $issue->details()),
            'underpayment' => $this->when($issue?->reason === 'underpaid', fn () => $issue->details()),
            'transfer_reviews' => $this->whenLoaded('shamCashReviews', fn ($reviews) => $reviews->map(fn (ShamCashReview $review) => [
                ...$review->details(),
                'transfer_reference' => $review->transfer_reference,
                'reviewed_by' => $review->reviewed_by,
                'reviewed_at' => $review->created_at,
            ])),
        ];
    }
}
