<?php

namespace App\Support;

class MoneyFormatter
{
    public static function round(float $amount, int $decimals): float
    {
        return round($amount, $decimals);
    }

    public static function format(float $amount, string $currency, string $symbol, int $decimals = 2): string
    {
        $formatted = number_format($amount, $decimals, '.', ',');

        return $symbol.' '.$formatted.' '.$currency;
    }
}
