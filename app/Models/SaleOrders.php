<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['user_id', 'address_id', 'shipping_method_id', 'status', 'shipping_cost', 'total'])]

class SaleOrders extends Model
{
    use SoftDeletes;
    public function shippingMethod()
    {
        return $this->belongsTo(ShippingMethods::class, 'shipping_method_id');
    }
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function address()
    {
        return $this->belongsTo(Address::class, 'address_id');
    }

    public function sale_order_items()
    {
        return $this->hasMany(SaleOrderItem::class, 'sale_order_id');
    }

    public function payment()
    {
        return $this->hasOne(Payment::class, 'sale_order_id');
    }

    public function invoice()
{
    return $this->hasOne(Invoices::class, 'sale_order_id');
}
}
