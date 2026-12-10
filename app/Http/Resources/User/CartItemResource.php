<?php

namespace App\Http\Resources\User;

use App\Domain\Currency\CurrencyConverter;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class CartItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $converter = app(CurrencyConverter::class);
        $currency = $converter->current();
        $variant = $this->productVariants;
        $product = $variant?->product;
        $stock = (int) ($variant?->inventory?->quantity ?? 0);

        $issues = $this->issues($variant, $product, $stock);

        $unitUsd = (float) ($variant->price ?? 0);
        $quantity = (int) $this->quantity;
        $unitLocal = $converter->convert($unitUsd, $currency);

        // Rounding rule: unit price is converted ONCE; the line total is
        // unit_price x quantity in the display currency, then rounded.
        $lineLocal = round($unitLocal * $quantity, $currency->decimalPlaces);

        $maxQuantity = null;
        $inStock = false;
        $lowStock = false;

        if ($variant && $product && $product->is_active) {
            $inStock = $stock > 0;
            $lowStock = $inStock && $stock <= (int) config('cart.low_stock_threshold');
            $maxQuantity = min(
                $stock,
                (int) config('cart.max_quantity_per_item')
            );
        }

        return [
            'id' => $this->id,
            'quantity' => $quantity,
            'max_quantity' => $maxQuantity,

            'unit_price' => Money::pair($unitUsd, $unitLocal, $currency),
            'compare_at_price' => null,
            'line_total' => Money::pair($unitUsd * $quantity, $lineLocal, $currency),

            'product' => $product ? [
                'id' => $product->id,
                'name' => $product->name,
                'slug' => null,
                'image_url' => $this->imageUrl($product),
            ] : null,

            'variant' => $variant ? [
                'id' => $variant->id,
                'sku' => $variant->sku,
                'options' => $variant->VariantSpecifications
                    ->map(fn ($vs) => [
                        'name' => $vs->specification?->name,
                        'value' => $vs->value,
                    ])
                    ->values()
                    ->all(),
                'image_url' => null,
                'stock' => [
                    'in_stock' => $inStock,
                    'low_stock' => $lowStock,
                ],
            ] : null,

            'issues' => $issues,
        ];
    }

    private function issues($variant, $product, $stock): array
    {
        if (! $variant || ! $product || ! $product->is_active) {
            return [[
                'code' => 'unavailable',
                'message' => __('cart.issues.unavailable'),
            ]];
        }

        $issues = [];

        if ($stock <= 0) {
            $issues[] = [
                'code' => 'out_of_stock',
                'message' => __('cart.issues.out_of_stock'),
            ];
        } elseif ((int) $this->quantity > $stock) {
            $issues[] = [
                'code' => 'quantity_exceeds_stock',
                'message' => __('cart.issues.quantity_exceeds_stock'),
            ];
        }

        return $issues;
    }

    private function imageUrl($product): ?string
    {
        $image = $product->productImages
            ->sortByDesc('is_primary')
            ->first();

        return $image ? Storage::disk('public')->url($image->path) : null;
    }
}
