<?php

namespace App\Domain\Orders;

use App\Models\SaleOrderItem;
use App\Models\SaleOrders;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;

class ReturnRefundAmount
{
    public function calculate(SaleOrders $order, SaleOrderItem $item, int $previousQuantity, int $quantity): BigDecimal
    {
        $paid = BigDecimal::min($order->payableAmount(), (string) $order->payment->amount);
        $scale = max(
            $paid->strippedOfTrailingZeros()->getScale(),
            $order->currency_code === 'SYP' ? 0 : 2,
        );
        $shipping = $order->shipping_cost_local !== null
            ? BigDecimal::of((string) $order->shipping_cost_local)
            : BigDecimal::of((string) ($order->shipping_cost ?? '0'))
                ->multipliedBy((string) ($order->exchange_rate ?? '1'))->toScale($scale, RoundingMode::HalfUp);
        $scale = max($scale, $shipping->strippedOfTrailingZeros()->getScale());
        $merchandise = BigDecimal::max(0, $paid->minus($shipping));
        $totalWeight = BigDecimal::zero();
        $precedingWeight = BigDecimal::zero();

        foreach ($order->sale_order_items()->orderBy('id')->get() as $line) {
            if ($line->unit_price_local !== null) {
                $scale = max($scale, BigDecimal::of((string) $line->unit_price_local)->strippedOfTrailingZeros()->getScale());
            }
            $weight = BigDecimal::of((string) $line->unit_price)->multipliedBy((int) $line->quantity);
            $totalWeight = $totalWeight->plus($weight);
            if ($line->id < $item->id) {
                $precedingWeight = $precedingWeight->plus($weight);
            }
        }
        if ($totalWeight->isZero()) {
            return BigDecimal::zero();
        }

        // Cumulative allocation keeps partial refunds within the paid merchandise total even after rounding.
        $unitWeight = BigDecimal::of((string) $item->unit_price);
        $through = fn (int $count) => $merchandise->multipliedBy($precedingWeight->plus($unitWeight->multipliedBy($count)))
            ->dividedBy($totalWeight, $scale, RoundingMode::HalfUp);

        return $through($previousQuantity + $quantity)->minus($through($previousQuantity));
    }
}
