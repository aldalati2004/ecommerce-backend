<?php

namespace App\Domain\Orders;

use App\Models\Address;
use Illuminate\Support\Arr;

final class OrderAddressSnapshot
{
    public static function deliveryFields(Address $address): array
    {
        return Arr::only($address->getAttributes(), [
            'id', 'address_line', 'city', 'state', 'country', 'postal_code',
        ]);
    }

    public static function reviewToken(Address $address): string
    {
        $fields = self::deliveryFields($address);
        ksort($fields);

        return hash_hmac('sha256', json_encode(
            ['delivery-address-v1', $address->user_id, $fields], JSON_THROW_ON_ERROR
        ), config('app.key'));
    }

    public static function capture(Address $address, string $source = 'checkout'): array
    {
        return ['source' => $source, 'address' => Arr::only($address->toArray(), [
            'id', 'user_id', 'address_line', 'city', 'state', 'country', 'postal_code',
            'deleted_at', 'created_at', 'updated_at',
        ])];
    }
}
