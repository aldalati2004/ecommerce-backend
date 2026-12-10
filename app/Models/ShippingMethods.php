<?php

namespace App\Models;

use App\Models\Concerns\BelongsToStore;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['name', 'cost', 'estimated_days'])]

class ShippingMethods extends Model
{
    use BelongsToStore;
    use SoftDeletes;

    public function saleorders()
    {
        return $this->belongsTo(SaleOrders::class, 'shipping_method_id');
    }
}
