<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['sale_order_id','product_variant_id','product_name','sku','quantity','unit_price'])]
class SaleOrderItem extends Model
{
    public function productVariant(){
        return $this->belongsTo(productVariant::class,'product_variant_id');
    }

    public function saleOrder(){
        return $this->belongsTo(SaleOrders::class,'sale_order_id');
    }
    
}
