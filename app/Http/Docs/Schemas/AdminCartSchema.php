<?php

namespace App\Http\Docs\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'AdminCart',
    required: ['cart_id', 'cartitems', 'user'],
    properties: [
        new OA\Property(property: 'cart_id', type: 'integer'),
        new OA\Property(property: 'cartitems', type: 'array', items: new OA\Items(
            required: ['id', 'quantity', 'variant'],
            properties: [
                new OA\Property(property: 'id', type: 'integer'),
                new OA\Property(property: 'quantity', type: 'integer'),
                new OA\Property(property: 'variant', type: 'object', nullable: true, properties: [
                    new OA\Property(property: 'id', type: 'integer'),
                    new OA\Property(property: 'sku', type: 'string'),
                    new OA\Property(property: 'price', oneOf: [new OA\Schema(type: 'string'), new OA\Schema(type: 'number')]),
                    new OA\Property(property: 'product', type: 'object', nullable: true, properties: [
                        new OA\Property(property: 'id', type: 'integer'),
                        new OA\Property(property: 'name', type: 'string'),
                    ]),
                    new OA\Property(property: 'variant_quantity', type: 'integer'),
                    new OA\Property(property: 'in_stock', type: 'boolean'),
                ]),
            ],
            type: 'object',
        )),
        new OA\Property(property: 'user', type: 'object', nullable: true, properties: [
            new OA\Property(property: 'id', type: 'integer'),
            new OA\Property(property: 'f_name', type: 'string'),
            new OA\Property(property: 'l_name', type: 'string'),
            new OA\Property(property: 'email', type: 'string', format: 'email'),
        ]),
    ],
    type: 'object',
)]
final class AdminCartSchema {}
