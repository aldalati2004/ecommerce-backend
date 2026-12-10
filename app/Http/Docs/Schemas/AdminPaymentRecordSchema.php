<?php

namespace App\Http\Docs\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'AdminPaymentRecord',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 3),
        new OA\Property(property: 'sale_order_id', type: 'integer', example: 3),
        new OA\Property(property: 'store_id', type: 'integer', example: 1),
        new OA\Property(property: 'branch_id', type: 'integer', example: 2),
        new OA\Property(property: 'collected_by', description: 'ID of the account that confirmed payment.', type: 'integer', nullable: true, example: 4),
        new OA\Property(property: 'status', type: 'string', example: 'paid'),
        new OA\Property(property: 'paid_at', type: 'string', nullable: true, example: '2026-12-03 17:04:33'),
        new OA\Property(property: 'payment_method', properties: [
            new OA\Property(property: 'id', type: 'integer', example: 1),
            new OA\Property(property: 'name', type: 'string', nullable: true, example: 'Sham Cash'),
            new OA\Property(property: 'code', type: 'string', nullable: true, example: 'sham_cash'),
        ], type: 'object'),
        new OA\Property(property: 'amount', description: 'Amount in currency_code. A paid record shows the confirmed amount.', example: '600000.0000'),
        new OA\Property(property: 'currency_code', type: 'string', example: 'SYP'),
        new OA\Property(property: 'amount_usd', description: 'USD total recorded at checkout, when available.', nullable: true, example: '60.00'),
        new OA\Property(property: 'exchange_rate', description: 'Units of the payment currency per USD at checkout.', example: '10000.00000000'),
        new OA\Property(property: 'transfer_reference', type: 'string', nullable: true, example: 'DEMO-301'),
        new OA\Property(property: 'required_amount', type: 'string', example: '150000'),
        new OA\Property(property: 'required_currency', type: 'string', example: 'SYP'),
        new OA\Property(property: 'review', ref: '#/components/schemas/ShamCashTransferReview'),
        new OA\Property(property: 'transfer_reviews', description: 'Review history, included in payment details.', type: 'array', items: new OA\Items(ref: '#/components/schemas/ShamCashTransferReview')),
        new OA\Property(property: 'underpayment', ref: '#/components/schemas/ShamCashUnderpayment'),
        new OA\Property(property: 'sale_order', properties: [
            new OA\Property(property: 'items', description: 'Included in the detail endpoint.', type: 'array', items: new OA\Items(
                properties: [
                    new OA\Property(property: 'product_name', type: 'string', example: 'Product'),
                    new OA\Property(property: 'sku', type: 'string', example: 'SKU-001'),
                    new OA\Property(property: 'quantity', type: 'integer', example: 1),
                    new OA\Property(property: 'unit_price_usd', example: '50.00'),
                    new OA\Property(property: 'unit_price_at_checkout', nullable: true, example: '500000.0000'),
                    new OA\Property(property: 'currency_code', type: 'string', example: 'SYP'),
                ],
                type: 'object',
            )),
        ], type: 'object', nullable: true),
    ],
    type: 'object',
)]
class AdminPaymentRecordSchema {}
