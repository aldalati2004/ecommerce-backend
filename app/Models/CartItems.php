<?php

namespace App\Models;

use App\Models\Concerns\BelongsToStore;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['cart_id', 'product_variant_id', 'quantity'])]
class CartItems extends Model
{
    use BelongsToStore;
    public function cart()
    {
        return $this->belongsTo(Cart::class, 'cart_id');
    }

    public function productVariants()
    {
        return $this->belongsTo(productVariant::class, 'product_variant_id');
    }
}
