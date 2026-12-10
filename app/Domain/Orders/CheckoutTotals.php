<?php

namespace App\Domain\Orders;

use App\Domain\Currency\Currency;
use App\Domain\Currency\CurrencyConverter;
use App\Models\Cart;
use App\Models\ShippingMethods;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;

class CheckoutTotals
{
    public function __construct(private readonly CurrencyConverter $converter) {}

    public function calculate(Cart $cart, ShippingMethods $shipping, Currency $currency): array
    {
        $shippingUsd = BigDecimal::of((string) $shipping->cost);
        $subtotal = BigDecimal::zero();
        foreach ($cart->cartitems as $item) {
            $subtotal = $subtotal->plus(
                BigDecimal::of((string) $item->productVariants->price)->multipliedBy((int) $item->quantity),
            );
        }

        $total = $subtotal->plus($shippingUsd);

        return [
            'shipping' => (string) $this->converter->convertDecimal($shippingUsd, $currency),
            'total' => (string) $this->converter->convertDecimal($total, $currency),
            'total_usd' => (string) $total->toScale(2, RoundingMode::HalfUp),
            'currency_code' => $currency->code,
            'exchange_rate' => $currency->rate,
        ];
    }
}
