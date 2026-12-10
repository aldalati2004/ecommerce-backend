<?php

namespace App\Models;

use App\Models\Concerns\BelongsToStore;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['name'])]
class Specification extends Model
{
    use BelongsToStore;
    use SoftDeletes;

    public function variantSpecifications()
    {
        return $this->hasMany(VariantSpecifications::class);
    }
}
