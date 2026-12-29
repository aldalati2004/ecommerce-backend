<?php

namespace App\Domain\Orders;

use App\Domain\Currency\Currency;
use App\Models\Cart;
use Brick\Math\BigDecimal;

final class CheckoutCartReview
{
    /** Load once for both the review token and CheckoutTotals. Lock only inside placeOrder. */
    public static function loadCatalog(Cart $cart, bool $lock = false): void
    {
        $ordered = static fn ($query) => $query->orderBy('id')->when($lock, fn ($q) => $q->lockForUpdate());
        // Lock parents before options. The FK on product_variant_id also makes
        // concurrent inserts wait for the variant lock on PostgreSQL.
        $cart->cartitems->load([
            'productVariants' => $ordered,
            'productVariants.product' => $ordered,
            'productVariants.VariantSpecifications' => $ordered,
            'productVariants.VariantSpecifications.specification' => $ordered,
        ]);
    }

    public static function token(Cart $cart, Currency $currency): string
    {
        $lines = [];
        foreach ($cart->cartitems->sortBy('id') as $item) {
            $variant = $item->productVariants;
            $options = [];
            foreach ($variant->VariantSpecifications as $option) {
                $options[] = [(int) $option->specification_id, $option->specification?->name, $option->value];
            }
            // Compare the actual choices, not their row IDs or retrieval order.
            usort($options, static fn ($a, $b) => $a[0] <=> $b[0] ?: strcmp((string) $a[2], (string) $b[2]));
            $lines[] = [
                $item->id, $variant->product_id, $variant->product->name, $variant->id, $variant->sku,
                $options, (int) $item->quantity, (string) BigDecimal::of((string) $variant->price)->strippedOfTrailingZeros(),
            ];
        }

        return hash_hmac('sha256', json_encode([
            'checkout-cart-v1', $cart->store_id, $cart->branch_id, $cart->user_id, $cart->id,
            $currency->code, $currency->decimalPlaces, $currency->rate, $lines,
        ], JSON_THROW_ON_ERROR), config('app.key'));
    }
}
