<?php

namespace App\Http\Resources\User;

use App\Domain\Currency\CurrencyConverter;
use App\Domain\Orders\CheckoutCartReview;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CartResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $converter = app(CurrencyConverter::class);
        $currency = $converter->current();

        $items = $this->cartitems ?? collect();
        $issuesCount = 0;
        $totalQuantity = 0;
        $subtotalUsd = 0.0;
        $subtotalLocal = 0.0;

        foreach ($items as $item) {
            $variant = $item->productVariants;
            $product = $variant?->product;
            $stock = $variant?->inventory?->quantity ?? 0;

            $totalQuantity += (int) $item->quantity;

            if (! $variant || ! $product || ! $product->is_active) {
                $issuesCount++;
            } elseif ($stock <= 0 || (int) $item->quantity > $stock) {
                $issuesCount++;
            }

            // Same rounding rule as CartItemResource: convert the unit USD
            // price once, then line_total = unit_price x quantity.
            $unitUsd = (float) ($variant->price ?? 0);
            $quantity = (int) $item->quantity;
            $unitLocal = $converter->convert($unitUsd, $currency);
            $subtotalUsd += $unitUsd * $quantity;
            $subtotalLocal += round($unitLocal * $quantity, $currency->decimalPlaces);
        }

        $subtotal = Money::pair($subtotalUsd, $subtotalLocal, $currency);

        return [
            'id' => $this->id,
            'cart_token' => $items->isNotEmpty() && $issuesCount === 0
                ? CheckoutCartReview::token($this->resource, $currency) : null,
            'currency' => $currency->code,
            'item_count' => $items->count(),
            'total_quantity' => $totalQuantity,

            'items' => CartItemResource::collection($items),

            'summary' => [
                'subtotal' => $subtotal,
                'discount' => Money::zero($currency),
                'shipping' => null,
                'tax' => null,
                // discount = 0, shipping/tax = null -> total = subtotal
                'total' => $subtotal,
            ],

            'warnings' => $issuesCount > 0
                ? [__('cart.warnings.items_with_issues', ['count' => $issuesCount])]
                : [],
        ];
    }

    /**
     * Payload for a user with no cart at all (same shape, zeroed).
     */
    public static function emptyData(): array
    {
        $converter = app(CurrencyConverter::class);
        $currency = $converter->current();
        $zero = Money::zero($currency);

        return [
            'id' => null,
            'cart_token' => null,
            'currency' => $currency->code,
            'item_count' => 0,
            'total_quantity' => 0,
            'items' => [],
            'summary' => [
                'subtotal' => $zero,
                'discount' => $zero,
                'shipping' => null,
                'tax' => null,
                'total' => $zero,
            ],
            'warnings' => [],
        ];
    }
}
