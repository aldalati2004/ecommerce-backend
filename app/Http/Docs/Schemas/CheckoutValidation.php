<?php

namespace App\Http\Docs\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'CheckoutValidation',
    type: 'object',
    properties: [
        new OA\Property(property: 'message', type: 'string'),
        new OA\Property(property: 'errors', type: 'object', properties: [
            new OA\Property(
                property: 'total',
                description: 'Returned when the final amount in the payment currency is zero or negative after rounding. Free shipping or free products are allowed if the total is positive.',
                type: 'array',
                items: new OA\Items(type: 'string'),
                example: ['The order total must be greater than zero. Check your cart and shipping method, then recalculate the total.'],
            ),
        ]),
    ],
)]
final class CheckoutValidation {}
