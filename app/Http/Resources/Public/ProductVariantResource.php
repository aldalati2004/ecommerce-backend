<?php

namespace App\Http\Resources\Public;

use App\Domain\Currency\CurrencyConverter;
use App\Http\Resources\Concerns\FormatsMoney;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class ProductVariantResource extends JsonResource
{
    use FormatsMoney;

    public function toArray(Request $request): array
    {

        $inventory = $this->inventory;

        return
            [
                'id' => $this->id,
                'sku' => $this->sku,
                'price' => $this->price,
                'price_money' => $this->money((float) $this->price),
                'currency' => app(CurrencyConverter::class)->current()->code,
                'quantity' => $inventory?->quantity ?? 0,

                'product' => $this->whenLoaded(
                    'product',
                    function ($product) use ($request) {
                        $images = $product->relationLoaded('productImages')
                            ? $product->productImages->sortByDesc('is_primary')
                            : collect();
                        $image = $images->first();

                        return [
                            'id' => $product->id,
                            'name' => $product->name,
                            'description' => $product->description,
                            'is_active' => $product->is_active,
                            'variant_count' => $this->when(isset($product->product_variants_count), fn () => (int) $product->product_variants_count),
                            'category_id' => $product->category_id,
                            'image_url' => $image ? Storage::disk('public')->url($image->path) : null,
                            'image_urls' => $this->when($request->boolean('include_images'), fn () => $images
                                ->map(fn ($photo) => Storage::disk('public')->url($photo->path))->values()->all()),
                        ];
                    }
                ),
                'specifications' => $this->whenLoaded('VariantSpecifications', fn ($values) => $values->filter(fn ($entry) => $entry->specification)
                    ->map(fn ($entry) => ['name' => $entry->specification->name, 'value' => $entry->value])->values()),

                'in_stock' => $this->when(
                    $this->relationLoaded('inventory'),
                    fn () => $this->inventory !== null
                        && $this->inventory->quantity > 0
                ),
                'available_quantity' => $this->whenLoaded(
                    'inventory',
                    function () {
                        return (int) ($this->inventory?->quantity ?? 0);
                    }
                ),

            ];
    }
}
