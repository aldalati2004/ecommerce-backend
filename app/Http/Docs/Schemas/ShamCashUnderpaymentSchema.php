<?php

namespace App\Http\Docs\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'ShamCashUnderpayment',
    description: 'An observed Sham Cash transfer below the amount required. The shortfall is informational and does not authorize a second transfer.',
    properties: [
        new OA\Property(property: 'required_amount', type: 'string', example: '150000'),
        new OA\Property(property: 'received_amount', type: 'string', example: '140000'),
        new OA\Property(property: 'shortfall', type: 'string', example: '10000'),
        new OA\Property(property: 'message', type: 'string', example: 'The amount received is less than required. Contact the store to resolve the transfer.'),
    ],
    type: 'object',
    nullable: true,
)]
class ShamCashUnderpaymentSchema {}
