<?php

namespace App\Models;

use App\Models\Concerns\BelongsToStore;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['category_id', 'brand_id', 'name', 'description', 'is_active'])]

class Product extends Model
{
    use BelongsToStore;
    use HasFactory, SoftDeletes;

    public function category()
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function brand()
    {
        return $this->belongsTo(Brand::class, 'brand_id');
    }

    public function productImages()
    {
        return $this->hasMany(ProductImages::class, 'product_id');
    }

    public function thumbnail()
    {
        return $this->hasOne(ProductImages::class, 'product_id')->orderByDesc('is_primary')->orderBy('id');
    }

    public function productVariants()
    {
        return $this->hasMany(productVariant::class);
    }
}
