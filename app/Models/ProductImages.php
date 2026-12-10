<?php

namespace App\Models;

use App\Models\Concerns\BelongsToStore;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['product_id', 'path', 'is_primary'])]
class ProductImages extends Model
{
    use BelongsToStore;
    use SoftDeletes;

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
