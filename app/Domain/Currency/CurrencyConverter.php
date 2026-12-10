<?php

namespace App\Domain\Currency;

use App\Support\MoneyFormatter;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;

class CurrencyConverter
{
    public function __construct(
        private readonly CurrencyRepository $currencies,
    ) {}

    /**
     * Convert a USD base amount into the given currency.
     * rate = units of target currency per 1 USD.
     */
    public function convert(float $usdAmount, Currency $to): float
    {
        if ($to->isBase) {
            return MoneyFormatter::round($usdAmount, $to->decimalPlaces);
        }

        return MoneyFormatter::round($usdAmount * $to->rate(), $to->decimalPlaces);
    }

    public function convertDecimal(BigDecimal $usdAmount, Currency $to): BigDecimal
    {
        return ($to->isBase ? $usdAmount : $usdAmount->multipliedBy($to->rate))
            ->toScale($to->decimalPlaces, RoundingMode::HalfUp);
    }

    public function toArray(float $amount, Currency $currency): array
    {
        return [
            'amount' => $amount,
            'currency' => $currency->code,
            'symbol' => $currency->symbol,
            'formatted' => MoneyFormatter::format($amount, $currency->code, $currency->symbol, $currency->decimalPlaces),
        ];
    }

    public function convertToArray(float $usdAmount, ?Currency $to = null): array
    {
        $to ??= $this->current();
        $converted = $this->convert($usdAmount, $to);

        return [
            'usd' => MoneyFormatter::round($usdAmount, 2),
            'local' => $this->toArray($converted, $to),
        ];
    }

    public function current(): Currency
    {
        return $this->currencies->resolve(
            request()->attributes->get('currency_code')
                ?? request()->header('X-Currency')
                ?? request()->query('currency')
        );
    }
}
