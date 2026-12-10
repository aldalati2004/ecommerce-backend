<?php

namespace App\Domain\Customers;

use libphonenumber\NumberParseException;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberUtil;

final class CustomerPhone
{
    public static function normalize(mixed $value): ?string
    {
        if (! is_string($value) || strlen($value) > 72 || ! preg_match('/\A[\p{Nd}+ .()\-]+\z/u', $value)) {
            return null;
        }

        $util = PhoneNumberUtil::getInstance();
        try {
            $number = $util->parse($value, 'SY');
        } catch (NumberParseException) {
            return null;
        }

        if (! $util->isValidNumber($number) || preg_match('/\A([0-9])\1+\z/', $util->getNationalSignificantNumber($number))) {
            return null;
        }

        return $util->format($number, PhoneNumberFormat::E164);
    }
}
