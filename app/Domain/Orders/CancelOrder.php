<?php

namespace App\Domain\Orders;

use App\Models\inventory;
use App\Models\SaleOrders;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CancelOrder
{
    public function __construct(private readonly OrderNotifications $notifications) {}

    public function cancel(int $orderId, ?int $customerId = null): SaleOrders
    {
        return DB::transaction(function () use ($orderId, $customerId) {
            $order = SaleOrders::with('sale_order_items')
                ->when($customerId !== null, fn ($orders) => $orders->where('user_id', $customerId))
                ->lockForUpdate()->findOrFail($orderId);
            if (! $order->canCancel()) {
                throw ValidationException::withMessages(['order' => __('orders.cancel_unavailable')]);
            }

            foreach ($order->sale_order_items as $item) {
                inventory::where('product_variant_id', $item->product_variant_id)->increment('quantity', $item->quantity);
            }
            $order->update(['status' => 'cancelled']);
            $order->shipment?->forceFill(['status' => 'cancelled'])->save();
            $this->notifications->customer($order, 'order_cancelled');
            $this->notifications->staff($order, 'order_cancelled', collectable: $order->payment?->isCash() ? $order->payment : null);

            return $order;
        }, 3);
    }
}
