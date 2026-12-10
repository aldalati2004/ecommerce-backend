<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBranch;
use App\Models\Concerns\BelongsToStore;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['sale_order_id', 'store_id', 'branch_id', 'invoice_number', 'issued_at'])]
class Invoices extends Model
{
    use BelongsToStore;
    use BelongsToBranch;

    public function scopeVisibleToCustomer(Builder $query): Builder
    {
        return $query->whereHas('saleOrder', fn (Builder $orders) => $orders
            ->where(fn (Builder $orders) => $orders->where('status', 'paid')
                ->orWhereDoesntHave('payment', fn (Builder $payments) => $payments->whereNotNull('merchant_reference'))));
    }

    public function saleOrder()
    {
        return $this->belongsTo(SaleOrders::class);
    }
}
