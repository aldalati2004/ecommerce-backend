<?php

namespace App\Domain\Customers;

use Random\Engine\Secure;
use Random\Randomizer;

final class CustomerCode
{
    public const LENGTH = 12;

    public const FORMAT = '(?=.*[A-Z])(?=.*[a-z])(?=.*[0-9])(?=.*_)[A-Za-z0-9_]{'.self::LENGTH.'}';

    public static function email(): string
    {
        $random = new Randomizer(new Secure);
        do {
            $code = $random->getBytesFromString('ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789_', self::LENGTH);
        } while (! preg_match('/\A'.self::FORMAT.'\z/', $code));

        return $code;
    }

    public static function digest(string ...$parts): string
    {
        return hash_hmac('sha256', implode("\0", $parts), (string) config('app.key'));
    }
}
