<?php

namespace App\Domain\Orders;

use App\Models\Address;
use Illuminate\Support\Arr;

final class OrderAddressSnapshot
{
    public static function capture(Address $address, string $source = 'checkout'): array
    {
        return ['source' => $source, 'address' => Arr::only($address->toArray(), [
            'id', 'user_id', 'address_line', 'city', 'state', 'country', 'postal_code',
            'deleted_at', 'created_at', 'updated_at',
        ])];
    }
}
