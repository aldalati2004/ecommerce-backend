<?php

namespace App\Http\Docs\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'OrderCancellationValidation',
    required: ['message', 'errors'],
    properties: [
        new OA\Property(property: 'message', type: 'string'),
        new OA\Property(property: 'errors', type: 'object', properties: [
            new OA\Property(property: 'order', type: 'array', items: new OA\Items(type: 'string'), example: [
                'This order could not be cancelled because inventory is missing for an item. Contact the store.',
            ]),
        ]),
    ],
    type: 'object',
)]
final class OrderCancellationValidation {}
