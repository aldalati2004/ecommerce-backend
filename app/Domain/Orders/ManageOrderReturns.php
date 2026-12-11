<?php

namespace App\Domain\Orders;

use App\Models\inventory;
use App\Models\OrderReturn;
use App\Models\SaleOrders;
use Brick\Math\BigDecimal;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ManageOrderReturns
{
    public function __construct(
        private readonly ReturnRefundAmount $refunds,
        private readonly OrderNotifications $notifications,
    ) {}

    public function request(int $orderId, int $customerId, array $data): OrderReturn
    {
        return DB::transaction(function () use ($orderId, $customerId, $data) {
            $order = SaleOrders::where('user_id', $customerId)->lockForUpdate()->findOrFail($orderId);
            if (! $order->canRequestReturn()) {
                throw ValidationException::withMessages(['order' => __('orders.return_unavailable')]);
            }

            $item = $order->sale_order_items()->findOrFail($data['sale_order_item_id']);
            $committed = $order->returns()->where('sale_order_item_id', $item->id)
                ->where('status', '<>', 'rejected')->sum('quantity');
            if ($data['quantity'] > $item->quantity - $committed) {
                throw ValidationException::withMessages(['quantity' => __('orders.return_quantity')]);
            }

            $return = $order->returns()->make([
                'sale_order_item_id' => $item->id,
                'quantity' => $data['quantity'],
                'reason' => $data['reason'],
                'status' => 'requested',
                'currency_code' => $order->currency_code,
            ]);
            $return->forceFill(['store_id' => $order->store_id, 'updated_by' => $customerId])->save();
            $key = 'return:'.$return->id.':requested';
            $this->notifications->customer($order, 'return_requested', $key);
            $this->notifications->staff($order, 'return_requested', $key);

            return $return->refresh();
        }, 3);
    }

    public function update(int $orderId, int $returnId, array $data, int $staffId): OrderReturn
    {
        try {
            return DB::transaction(function () use ($orderId, $returnId, $data, $staffId) {
                $order = SaleOrders::lockForUpdate()->findOrFail($orderId);
                $return = $order->returns()->findOrFail($returnId);
                $status = $data['status'];

                if ($status === 'refunded') {
                    $this->validateRefund($return, $data);
                }
                if ($return->status === $status) {
                    return $return;
                }
                if (! in_array($status, OrderReturn::NEXT[$return->status], true)) {
                    throw ValidationException::withMessages(['status' => __('orders.return_transition')]);
                }

                if ($status === 'received') {
                    $this->receive($order, $return, (bool) $data['restock']);
                }
                if ($status === 'refunded') {
                    $return->forceFill(['refund_reference' => strtoupper($data['refund_reference']), 'refunded_at' => now()]);
                }
                if (in_array($status, ['approved', 'rejected'], true)) {
                    $return->forceFill(['reviewed_at' => now()]);
                }
                $return->forceFill([
                    'status' => $status,
                    'updated_by' => $staffId,
                    'review_note' => $data['review_note'] ?? $return->review_note,
                ])->save();

                $this->notifications->customer($order, 'return_'.$status, 'return:'.$returnId.':'.$status);

                return $return->refresh();
            }, 3);
        } catch (UniqueConstraintViolationException $exception) {
            if ($data['status'] !== 'refunded') {
                throw $exception;
            }

            throw ValidationException::withMessages(['refund_reference' => __('orders.refund_reference_used')]);
        }
    }

    private function receive(SaleOrders $order, OrderReturn $return, bool $restock): void
    {
        $item = $order->sale_order_items()->findOrFail($return->sale_order_item_id);
        $alreadyReceived = (int) $order->returns()
            ->where('sale_order_item_id', $item->id)
            ->whereNotNull('received_at')->sum('quantity');
        $amount = $this->refunds->calculate($order, $item, $alreadyReceived, (int) $return->quantity);

        if ($restock) {
            if (! $item->productVariant()->where('store_id', $order->store_id)->exists()) {
                throw ValidationException::withMessages(['restock' => __('orders.restock_unavailable')]);
            }
            $scope = ['store_id' => $order->store_id, 'branch_id' => $order->branch_id, 'product_variant_id' => $item->product_variant_id];
            DB::table('inventories')->insertOrIgnore($scope + ['quantity' => 0, 'created_at' => now(), 'updated_at' => now()]);
            $stock = inventory::withoutGlobalScopes(['store', 'branch'])->where($scope)->lockForUpdate()->firstOrFail();
            $stock->increaseStock((int) $return->quantity);
        }
        $return->forceFill(['restocked' => $restock, 'refund_amount' => (string) $amount, 'received_at' => now()]);
    }

    private function validateRefund(OrderReturn $return, array $data): void
    {
        if ($return->refund_amount === null || ! BigDecimal::of($return->refund_amount)->isPositive()
            || ! BigDecimal::of($data['amount'])->isEqualTo($return->refund_amount)
            || $return->currency_code !== $data['currency_code']) {
            throw ValidationException::withMessages(['amount' => __('orders.refund_amount')]);
        }
        if ($return->refund_reference && $return->refund_reference !== strtoupper($data['refund_reference'])) {
            throw ValidationException::withMessages(['refund_reference' => __('orders.refund_already_recorded')]);
        }
    }
}
