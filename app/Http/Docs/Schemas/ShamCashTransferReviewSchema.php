<?php

namespace App\Http\Docs\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'ShamCashTransferReview',
    properties: [
        new OA\Property(property: 'reason', type: 'string', enum: ['underpaid', 'overpaid', 'currency_mismatch', 'matched'], example: 'underpaid'),
        new OA\Property(property: 'required_amount', type: 'string', example: '150000'),
        new OA\Property(property: 'required_currency', type: 'string', example: 'SYP'),
        new OA\Property(property: 'received_amount', type: 'string', example: '140000'),
        new OA\Property(property: 'received_currency', type: 'string', example: 'SYP'),
        new OA\Property(property: 'shortfall', type: 'string', nullable: true, example: '10000'),
        new OA\Property(property: 'message', type: 'string'),
    ],
    type: 'object',
    nullable: true,
)]
class ShamCashTransferReviewSchema {}
