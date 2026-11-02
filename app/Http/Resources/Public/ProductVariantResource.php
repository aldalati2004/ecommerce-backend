<?php

namespace App\Http\Resources\Public;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductVariantResource extends JsonResource
{
    public function toArray(Request $request): array
    {

        $inventory = $this->inventory;
        return
            [
                'id' => $this->id,
                'sku' => $this->sku,
                'price' => $this->price,
                'quantity' => $inventory->quantity,

                'product' => $this->whenLoaded(
                    'product',
                    function ($product) {
                        return [
                            'id' => $product->id,
                            'name' => $product->name,
                            'is_active' => $product->is_active
                        ];
                    }
                ),
               


                'in_stock' => $this->when(
                    $this->relationLoaded('inventory'),
                    fn() => $this->inventory !== null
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
