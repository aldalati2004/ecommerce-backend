<?php

namespace App\Models;

use App\Models\Concerns\BelongsToStore;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['product_id', 'sku', 'price'])]

class productVariant extends Model
{
    use BelongsToStore;
    use SoftDeletes;

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function VariantSpecifications()
    {
        return $this->hasMany(VariantSpecifications::class, 'product_variant_id');
    }

    public function inventory()
    {
        return $this->hasOne(inventory::class, 'product_variant_id');
    }

    public function cartItems()
    {
        return $this->hasMany(CartItems::class, 'product_variant_id');
    }
}
