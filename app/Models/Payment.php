<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['sale_order_id', 'payment_method_id', 'amount', 'status', 'paid_at'])]
class Payment extends Model
{
    use SoftDeletes;
    public function paymentMethod()
    {
        return $this->belongsTo(PaymentMethod::class, 'payment_method_id');
    }

    public function saleOrder()
    {
        return $this->belongsTo(SaleOrders::class, 'sale_order_id');
    }
}
