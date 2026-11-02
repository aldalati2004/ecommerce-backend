<?php

namespace App\Http\Resources\User;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CartItemResource extends JsonResource
{

    public function toArray(Request $request): array
    {
        $variant = $this->productVariants;
        return [
            'cart item id' => $this->id,
            'quantity' => $this->quantity,

            'variant' => $variant ? [
                'id' => $variant->id,
                'sku' => $variant->sku,
                'price' => $variant->price,

                'product' => $variant->product ? [
                    'id' => $variant->product->id,
                    'name' => $variant->product->name,

                ] : null,
                'variant_quantity' => $variant->inventory?->quantity ?? 0,
                'in_stock' => ($variant->inventory?->quantity ?? 0) > 0,
            ] : null,
        ];
    }
}