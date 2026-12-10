<?php

namespace App\Domain\Payments;

use Illuminate\Validation\ValidationException;

class ShamCashCurrency
{
    public const SUPPORTED = ['USD', 'SYP'];

    public static function supports(string $currency): bool
    {
        return in_array($currency, self::SUPPORTED, true);
    }

    public static function validate(string $currency): void
    {
        if (! self::supports($currency)) {
            throw ValidationException::withMessages([
                'currency_code' => 'Sham Cash accepts USD and SYP only. Select one of these currencies for checkout.',
            ]);
        }
    }
}
