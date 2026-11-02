<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SaleOrders;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class SaleOrdersController extends Controller
{
    public function index()
    {
        $saleOrder = QueryBuilder::for(SaleOrders::query()->with([
            'user',
            'address',
            'shippingMethod',
        ]))
            ->allowedFilters(
                AllowedFilter::exact('user_id'),
                AllowedFilter::exact('address_id'),
                AllowedFilter::exact('shipping_method_id'),

                AllowedFilter::exact('status'),

                AllowedFilter::callback('search', function ($query, $value) {
                    $query->where(function ($q) use ($value) {
                        $q->where('id', $value)
                            ->orWhereHas('user', function ($userQuery) use ($value) {
                                $userQuery->where('name', 'ILIKE', "%{$value}%")
                                    ->orWhere('email', 'ILIKE', "%{$value}%");
                            });
                    });
                }),
            )->allowedSorts('user_id', 'status', 'shipping_method_id', 'address_id', 'created_at')
            ->defaultSort('-created_at')
            ->paginate(10)
            ->appends(request()->query());

        return response()->json($saleOrder, 200);
    }

    public function show(int $id)
    {
        $saleOrder = SaleOrders::findOrFail($id);
        return response()->json($saleOrder, 200);
    }

    public function Cancel_Order(int $order_id)
    {

        $order = SaleOrders::findOrFail($order_id);

        if ($order->status === 'cancelled') {
            return response()->json([
                'message' => 'Order is already cancelled.',
            ], 422);
        }

        $order->update([
            'status' => 'cancelled',
        ]);

        return response()->json([
            'message' => 'Order has been cancelled successfully.',
            'order' => $order,
        ], 200);
    }
}
