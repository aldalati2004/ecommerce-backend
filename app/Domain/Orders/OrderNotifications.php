<?php

namespace App\Domain\Orders;

use App\Models\OrderNotification;
use App\Models\Payment;
use App\Models\SaleOrders;
use App\Models\Store;
use App\Models\User;
use App\Support\BranchStaff;
use Illuminate\Database\Eloquent\Builder;

class OrderNotifications
{
    public function customer(SaleOrders $order, string $type, ?string $key = null): void
    {
        $this->write($order, [$order->user_id], 'customer', $type, $key ?? $type);
    }

    public function staff(SaleOrders $order, string $type, ?string $key = null, ?Payment $collectable = null): void
    {
        $manager = Store::whereKey($order->store_id)->value('manager_id');
        $recipients = User::where(function (Builder $users) use ($order, $manager, $collectable): void {
            $users->whereHas('roles', fn (Builder $role) => $role->where('guard_name', 'web')->where('name', 'super_admin'));
            if ($manager !== null) {
                $users->orWhere(fn (Builder $user) => $user->whereKey($manager)->where('store_id', $order->store_id)
                    ->whereHas('roles', fn (Builder $role) => $role->where('guard_name', 'web')->where('name', 'admin')));
            }
            $roles = $collectable
                ? [BranchStaff::MANAGER, BranchStaff::ACCOUNTANT, BranchStaff::CASHIER]
                : [BranchStaff::MANAGER];
            $users->orWhere(fn (Builder $user) => $user->where('store_id', $order->store_id)
                ->where('branch_id', $order->branch_id)
                ->whereHas('roles', fn (Builder $role) => $role->where('guard_name', 'web')->whereIn('name', $roles)));
        })->pluck('id')->all();

        $this->write($order, $recipients, 'staff', $type, $key ?? $type, $collectable);
    }

    private function write(SaleOrders $order, array $recipients, string $audience, string $type, string $key, ?Payment $payment = null): void
    {
        if ($recipients === []) {
            return;
        }

        $createdAt = now();
        $rows = array_map(fn ($recipient) => [
            'user_id' => $recipient,
            'store_id' => $order->store_id,
            'branch_id' => $order->branch_id,
            'sale_order_id' => $order->id,
            'payment_id' => $payment?->id,
            'audience' => $audience,
            'type' => $type,
            'event_key' => $key,
            'created_at' => $createdAt,
        ], $recipients);

        // A retry keeps the original timestamp and read state.
        OrderNotification::query()->upsert($rows, ['user_id', 'audience', 'sale_order_id', 'event_key'], ['event_key']);
    }
}
