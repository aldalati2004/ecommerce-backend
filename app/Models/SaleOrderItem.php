<?php

namespace App\Models;

use App\Models\Concerns\BelongsToStore;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['sale_order_id', 'product_variant_id', 'product_name', 'sku', 'quantity', 'unit_price', 'currency_code', 'exchange_rate', 'unit_price_local'])]
class SaleOrderItem extends Model
{
    use BelongsToStore;
    public function productVariant()
    {
        return $this->belongsTo(productVariant::class, 'product_variant_id');
    }

    public function saleOrder()
    {
        return $this->belongsTo(SaleOrders::class, 'sale_order_id');
    }
}
