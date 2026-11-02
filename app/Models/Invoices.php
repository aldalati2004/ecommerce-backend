<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['sale_order_id', 'invoice_number', 'issued_at'])]
class Invoices extends Model
{

    public function saleOrder()
    {
        return $this->belongsTo(SaleOrders::class);
    }
}
