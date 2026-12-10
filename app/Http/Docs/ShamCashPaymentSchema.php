<?php

namespace App\Http\Docs;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'ShamCashPayment',
    properties: [
        new OA\Property(property: 'payment_id', type: 'integer', example: 12),
        new OA\Property(property: 'merchant_reference', type: 'string', format: 'uuid', nullable: true),
        new OA\Property(property: 'transfer_reference', type: 'string', nullable: true, example: 'DEMO-301'),
        new OA\Property(property: 'qr_image_url', description: 'Fetch using the customer Bearer token.', type: 'string', format: 'uri', nullable: true),
        new OA\Property(property: 'amount', type: 'string', example: '150000'),
        new OA\Property(property: 'currency_code', type: 'string', example: 'SYP'),
        new OA\Property(property: 'verification_status', type: 'string', example: 'awaiting_payment'),
        new OA\Property(property: 'review', ref: '#/components/schemas/ShamCashTransferReview'),
        new OA\Property(property: 'underpayment', ref: '#/components/schemas/ShamCashUnderpayment'),
        new OA\Property(property: 'order_id', description: 'Included when polling order status.', type: 'integer', example: 12),
        new OA\Property(property: 'order_status', description: 'Included when polling order status.', type: 'string', example: 'awaiting_payment'),
        new OA\Property(property: 'invoice', description: 'Included when polling order status. Null until the payment is confirmed.', type: 'object', nullable: true),
    ],
    type: 'object',
)]
class ShamCashPaymentSchema {}
