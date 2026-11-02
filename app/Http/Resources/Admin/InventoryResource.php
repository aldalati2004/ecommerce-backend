<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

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

                    return [
                        'product_variant_id'=>$variant->id,
                        'sku' => $variant->sku,

                        'product' => $variant->relationLoaded('product')
                            && $variant->product !== null
                            ? [

                                'name' => $variant->product->name,
                                'is_active' => $variant->product->is_active,
                            ]
                            : null,
                    ];
                }
            ),

        ];
    }
}
