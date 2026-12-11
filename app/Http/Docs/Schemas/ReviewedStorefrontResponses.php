<?php

namespace App\Http\Docs\Schemas;

use OpenApi\Attributes as OA;

// Success response schemas verified against Laravel HTTP fixtures on SQLite and PostgreSQL.
#[OA\Schema(
    schema: 'ReviewedStorefrontOrderNotificationsIndex',
    type: 'object',
    properties: [
        new OA\Property(property: 'current_page', type: 'integer'),
        new OA\Property(
            property: 'data',
            type: 'array',
            items: new OA\Items(
                type: 'object',
                properties: [
                    new OA\Property(property: 'created_at', type: 'string'),
                    new OA\Property(property: 'id', type: 'integer'),
                    new OA\Property(property: 'message', type: 'string'),
                    new OA\Property(property: 'order_id', type: 'integer'),
                    new OA\Property(property: 'payment_id', type: 'integer', nullable: true),
                    new OA\Property(property: 'read_at', type: 'string', nullable: true),
                    new OA\Property(property: 'title', type: 'string'),
                    new OA\Property(property: 'type', type: 'string'),
                ],
            ),
        ),
        new OA\Property(property: 'last_page', type: 'integer'),
        new OA\Property(property: 'unread_count', type: 'integer'),
    ],
)]
#[OA\Schema(
    schema: 'ReviewedStorefrontShamCashSandboxInvoke',
    type: 'object',
    properties: [
        new OA\Property(property: 'invoice', ref: '#/components/schemas/ReviewedInvoice'),
        new OA\Property(property: 'order_id', type: 'integer'),
        new OA\Property(property: 'order_status', type: 'string'),
        new OA\Property(property: 'simulation', type: 'boolean'),
    ],
)]
#[OA\Schema(
    schema: 'ReviewedStorefrontShamCashUpload',
    type: 'object',
    properties: [
        new OA\Property(property: 'code', type: 'string'),
        new OA\Property(property: 'id', type: 'integer'),
        new OA\Property(property: 'is_active', type: 'boolean'),
    ],
)]
final class ReviewedStorefrontResponses {}
