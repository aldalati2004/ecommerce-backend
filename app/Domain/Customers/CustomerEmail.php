<?php

namespace App\Domain\Customers;

final class CustomerEmail
{
    public static function normalize(mixed $value): ?string
    {
        return is_string($value) ? strtolower(trim($value)) : null;
    }
}
