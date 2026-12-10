<?php

namespace App\Domain\Orders;

use App\Models\OrderShipment;
use App\Models\SaleOrders;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpdateOrderShipment
{
    public function __construct(private readonly OrderNotifications $notifications) {}

    public function update(int $orderId, array $data, int $staffId): OrderShipment
    {
        return DB::transaction(function () use ($orderId, $data, $staffId) {
            $order = SaleOrders::lockForUpdate()->findOrFail($orderId);
            if (! $order->canShip()) {
                throw ValidationException::withMessages(['status' => __('orders.shipping_unavailable')]);
            }

            $current = $order->shipmentStatus();
            $next = $data['status'];
            $shipment = $order->shipment ?? $order->shipment()->make();
            if ($current === 'delivered' && $next === $current && $shipment->exists) {
                return $shipment;
            }
            if ($next !== $current && ! in_array($next, OrderShipment::NEXT[$current], true)) {
                throw ValidationException::withMessages(['status' => __('orders.shipping_transition')]);
            }

            $shipment->forceFill(Arr::only($data, ['carrier', 'tracking_number', 'estimated_delivery_date']));
            if (in_array($next, ['shipped', 'out_for_delivery', 'delivered'], true)
                && (! filled($shipment->carrier) || ! filled($shipment->tracking_number))) {
                throw ValidationException::withMessages(['tracking_number' => __('orders.tracking_required')]);
            }

            $timestamp = $next.'_at';
            $shipment->forceFill([
                'status' => $next,
                $timestamp => $shipment->{$timestamp} ?? now(),
                'updated_by' => $staffId,
            ])->save();

            if ($next !== $current) {
                $this->notifications->customer($order, 'shipment_'.$next);
            }

            return $shipment->refresh();
        }, 3);
    }
}
