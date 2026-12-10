<?php

namespace App\Http\Docs;

use App\Domain\Payments\ShamCashCurrency;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'PaymentMethod',
    required: ['id', 'name', 'is_active'],
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'name', type: 'string', example: 'cash'),
        new OA\Property(property: 'code', type: 'string', nullable: true, example: 'sham_cash'),
        new OA\Property(property: 'description', type: 'string', nullable: true, example: 'Cash on delivery (COD)'),
        new OA\Property(property: 'is_active', type: 'boolean', example: true),
        new OA\Property(property: 'supported_currencies', description: 'Method-specific checkout currencies, or null when the method has no additional restriction.', type: 'array', items: new OA\Items(type: 'string'), nullable: true, example: ShamCashCurrency::SUPPORTED),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time', nullable: true),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time', nullable: true),
        new OA\Property(property: 'deleted_at', type: 'string', format: 'date-time', nullable: true),
    ],
    type: 'object',
)]
class PaymentMethodSchema {}
