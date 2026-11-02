<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
#[Fillable(['product_variant_id','specification_id','value'])]
class VariantSpecifications extends Model
{
    use SoftDeletes;
    public function specification(){
        return $this->belongsTo(Specification::class, 'specification_id');
    }

    public function productVariant()
    {
        return $this->belongsTo(productVariant::class, 'product_variant_id');
    }
}
