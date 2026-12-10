<?php

namespace App\Http\Docs\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'Currency',
    required: ['code', 'name', 'symbol', 'rate'],
    properties: [
        new OA\Property(property: 'code', type: 'string', example: 'USD'),
        new OA\Property(property: 'name', type: 'string', example: 'US Dollar'),
        new OA\Property(property: 'name_ar', type: 'string', example: 'دولار أمريكي', nullable: true),
        new OA\Property(property: 'label', type: 'string', example: 'US Dollar', description: 'Translated label based on X-Locale'),
        new OA\Property(property: 'symbol', type: 'string', example: '$'),
        new OA\Property(property: 'decimal_places', type: 'integer', example: 2),
        new OA\Property(property: 'rate', type: 'number', format: 'float', example: 1.0, description: 'Units of this currency per 1 USD'),
        new OA\Property(property: 'is_base', type: 'boolean', example: true),
    ],
    type: 'object'
)]
class CurrencySchema {}
