<?php

namespace App\Support;

use App\Domain\Currency\Currency;
use App\Domain\Currency\CurrencyConverter;

/**
 * Single source for the API money shape:
 *
 *   [
 *     'amount'    => '15587000',        // decimal STRING, never float
 *     'currency'  => 'SYP',
 *     'formatted' => '15,587,000 SYP',  // currency code shown ONCE
 *     'base'      => [                  // USD base (system is dual-currency)
 *       'amount'    => '1199.00',
 *       'currency'  => 'USD',
 *       'formatted' => '$1,199.00',
 *     ],
 *   ]
 *
 * Rounding rule (shared with checkout): the unit USD price is converted ONCE
 * into the display currency; derived amounts (line totals, subtotals) are
 * computed in the display currency from that already-rounded unit price.
 */
final class Money
{
    /**
     * Build a Money object from a USD amount, converting to the current
     * (or given) display currency.
     */
    public static function of(float $usdAmount, ?Currency $to = null): array
    {
        $converter = app(CurrencyConverter::class);
        $to ??= $converter->current();

        return self::pair(
            $usdAmount,
            $converter->convert($usdAmount, $to),
            $to
        );
    }

    /**
     * Build a Money object when the display-currency amount is already known
     * (e.g. line totals computed as unit_price x quantity).
     */
    public static function pair(float $usdAmount, float $localAmount, Currency $to): array
    {
        return [
            'amount' => self::decimal($localAmount, $to->decimalPlaces),
            'currency' => $to->code,
            'formatted' => self::formatted($localAmount, $to->decimalPlaces, $to->code),
            'base' => [
                'amount' => self::decimal($usdAmount, 2),
                'currency' => 'USD',
                'formatted' => self::usdFormatted($usdAmount),
            ],
        ];
    }

    /**
     * Zero Money in the given (or current) currency.
     */
    public static function zero(?Currency $to = null): array
    {
        $to ??= app(CurrencyConverter::class)->current();

        return self::pair(0.0, 0.0, $to);
    }

    private static function decimal(float $amount, int $decimals): string
    {
        return number_format($amount, $decimals, '.', '');
    }

    private static function formatted(float $amount, int $decimals, string $code): string
    {
        $formatted = number_format($amount, $decimals, '.', ',').' '.$code;

        return self::localizedDigits($formatted);
    }

    private static function usdFormatted(float $amount): string
    {
        return self::localizedDigits('$'.number_format($amount, 2, '.', ','));
    }

    /**
     * Arabic locale renders Eastern Arabic-Indic digits.
     */
    private static function localizedDigits(string $value): string
    {
        if (app()->getLocale() !== 'ar') {
            return $value;
        }

        return strtr($value, [
            '0' => '٠', '1' => '١', '2' => '٢', '3' => '٣', '4' => '٤',
            '5' => '٥', '6' => '٦', '7' => '٧', '8' => '٨', '9' => '٩',
        ]);
    }
}
