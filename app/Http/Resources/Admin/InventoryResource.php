<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class InventoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'quantity' => $this->quantity,
            'productvariant' => $this->whenLoaded(
                'productvariant',
                function () {
                    $variant = $this->productvariant;
                    if (! $variant) {
                        return null;
                    }
                    $product = $variant->relationLoaded('product') ? $variant->product : null;

                    return [
                        'product_variant_id' => $variant->id,
                        'sku' => $variant->sku,

                        'product' => $product ? [
                            'id' => $product->id,
                            'name' => $product->name,
                            'is_active' => $product->is_active,
                            'image_url' => $product->relationLoaded('thumbnail') && $product->thumbnail
                                ? Storage::disk('public')->url($product->thumbnail->path) : null,
                        ] : null,
                    ];
                }
            ),

        ];
    }
}
