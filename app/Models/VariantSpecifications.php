<?php

namespace App\Models;

use App\Models\Concerns\BelongsToStore;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['product_variant_id', 'specification_id', 'value'])]
class VariantSpecifications extends Model
{
    use BelongsToStore;
    use SoftDeletes;

    public function specification()
    {
        return $this->belongsTo(Specification::class, 'specification_id');
    }

    public function productVariant()
    {
        return $this->belongsTo(productVariant::class, 'product_variant_id');
    }
}
