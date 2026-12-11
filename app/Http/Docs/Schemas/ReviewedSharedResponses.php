<?php

namespace App\Http\Docs\Schemas;

use OpenApi\Attributes as OA;

// Success response schemas verified against Laravel HTTP fixtures on SQLite and PostgreSQL.
#[OA\Schema(
    schema: 'ReviewedAddress',
    type: 'object',
    properties: [
        new OA\Property(property: 'address_line', type: 'string'),
        new OA\Property(property: 'city', type: 'string'),
        new OA\Property(property: 'country', type: 'string'),
        new OA\Property(property: 'created_at', type: 'string'),
        new OA\Property(property: 'deleted_at', type: 'string', nullable: true),
        new OA\Property(property: 'id', type: 'integer'),
        new OA\Property(property: 'postal_code', type: 'string'),
        new OA\Property(property: 'updated_at', type: 'string'),
        new OA\Property(property: 'user_id', type: 'integer'),
    ],
)]
#[OA\Schema(
    schema: 'ReviewedHistoricalAddress',
    description: 'Shipping address captured at checkout, or a best-effort legacy copy. Null when unavailable.',
    nullable: true,
    type: 'object',
    properties: [
        new OA\Property(property: 'address_line', type: 'string'),
        new OA\Property(property: 'city', type: 'string', example: 'Damascus'),
        new OA\Property(property: 'country', type: 'string'),
        new OA\Property(property: 'created_at', type: 'string'),
        new OA\Property(property: 'deleted_at', type: 'string', nullable: true),
        new OA\Property(property: 'id', type: 'integer'),
        new OA\Property(property: 'postal_code', type: 'string'),
        new OA\Property(property: 'updated_at', type: 'string'),
        new OA\Property(property: 'user_id', type: 'integer'),
    ],
)]
#[OA\Schema(
    schema: 'ReviewedBrand',
    type: 'object',
    properties: [
        new OA\Property(property: 'created_at', type: 'string'),
        new OA\Property(property: 'deleted_at', type: 'string', nullable: true),
        new OA\Property(property: 'description', type: 'string'),
        new OA\Property(property: 'id', type: 'integer'),
        new OA\Property(property: 'is_active', anyOf: [new OA\Schema(type: 'boolean'), new OA\Schema(type: 'integer')]),
        new OA\Property(property: 'name', type: 'string'),
        new OA\Property(property: 'store_id', type: 'integer'),
        new OA\Property(property: 'updated_at', type: 'string'),
    ],
)]
#[OA\Schema(
    schema: 'ReviewedCategory',
    type: 'object',
    properties: [
        new OA\Property(property: 'created_at', type: 'string'),
        new OA\Property(property: 'deleted_at', type: 'string', nullable: true),
        new OA\Property(property: 'description', type: 'string', nullable: true),
        new OA\Property(property: 'id', type: 'integer'),
        new OA\Property(property: 'is_active', anyOf: [new OA\Schema(type: 'boolean'), new OA\Schema(type: 'integer')]),
        new OA\Property(property: 'name', type: 'string'),
        new OA\Property(property: 'store_id', type: 'integer'),
        new OA\Property(property: 'updated_at', type: 'string'),
    ],
)]
#[OA\Schema(
    schema: 'ReviewedCurrency',
    type: 'object',
    properties: [
        new OA\Property(property: 'code', type: 'string'),
        new OA\Property(property: 'decimal_places', type: 'integer'),
        new OA\Property(property: 'id', type: 'integer'),
        new OA\Property(property: 'is_active', type: 'boolean'),
        new OA\Property(property: 'is_base', type: 'boolean'),
        new OA\Property(property: 'name', type: 'string'),
        new OA\Property(property: 'name_ar', type: 'string', nullable: true),
        new OA\Property(property: 'rate', type: 'string'),
        new OA\Property(property: 'symbol', type: 'string'),
    ],
)]
#[OA\Schema(
    schema: 'ReviewedInvoice',
    type: 'object',
    properties: [
        new OA\Property(property: 'branch_id', type: 'integer'),
        new OA\Property(property: 'created_at', type: 'string'),
        new OA\Property(property: 'id', type: 'integer'),
        new OA\Property(property: 'invoice_number', type: 'string'),
        new OA\Property(property: 'issued_at', type: 'string'),
        new OA\Property(property: 'sale_order_id', type: 'integer'),
        new OA\Property(property: 'store_id', type: 'integer'),
        new OA\Property(property: 'updated_at', type: 'string'),
    ],
)]
#[OA\Schema(
    schema: 'ReviewedItem',
    type: 'object',
    properties: [
        new OA\Property(property: 'cart_id', type: 'integer'),
        new OA\Property(property: 'created_at', type: 'string'),
        new OA\Property(property: 'id', type: 'integer'),
        new OA\Property(property: 'product_variant_id', type: 'integer'),
        new OA\Property(property: 'quantity', type: 'integer'),
        new OA\Property(property: 'store_id', type: 'integer'),
        new OA\Property(property: 'updated_at', type: 'string'),
    ],
)]
#[OA\Schema(
    schema: 'ReviewedLineTotal',
    type: 'object',
    properties: [
        new OA\Property(property: 'amount', type: 'string'),
        new OA\Property(
            property: 'base',
            type: 'object',
            properties: [
                new OA\Property(property: 'amount', type: 'string'),
                new OA\Property(property: 'currency', type: 'string'),
                new OA\Property(property: 'formatted', type: 'string'),
            ],
        ),
        new OA\Property(property: 'currency', type: 'string'),
        new OA\Property(property: 'formatted', type: 'string'),
    ],
)]
#[OA\Schema(
    schema: 'ReviewedLinks',
    type: 'object',
    properties: [
        new OA\Property(property: 'active', type: 'boolean'),
        new OA\Property(property: 'label', type: 'string'),
        new OA\Property(property: 'page', type: 'integer', nullable: true),
        new OA\Property(property: 'url', type: 'string', nullable: true),
    ],
)]
#[OA\Schema(
    schema: 'ReviewedLinks2',
    type: 'object',
    properties: [
        new OA\Property(property: 'first', type: 'string'),
        new OA\Property(property: 'last', type: 'string'),
        new OA\Property(property: 'next', type: 'string', nullable: true),
        new OA\Property(property: 'prev', type: 'string', nullable: true),
    ],
)]
#[OA\Schema(
    schema: 'ReviewedLocal',
    type: 'object',
    properties: [
        new OA\Property(property: 'amount', type: 'number'),
        new OA\Property(property: 'currency', type: 'string'),
        new OA\Property(property: 'formatted', type: 'string'),
        new OA\Property(property: 'symbol', type: 'string'),
    ],
)]
#[OA\Schema(
    schema: 'ReviewedMessage',
    type: 'object',
    properties: [
        new OA\Property(property: 'message', type: 'string'),
    ],
    required: ['message'],
)]
#[OA\Schema(
    schema: 'ReviewedMeta',
    type: 'object',
    properties: [
        new OA\Property(property: 'current_page', type: 'integer'),
        new OA\Property(property: 'from', type: 'integer'),
        new OA\Property(property: 'last_page', type: 'integer'),
        new OA\Property(property: 'links', type: 'array', items: new OA\Items(ref: '#/components/schemas/ReviewedLinks')),
        new OA\Property(property: 'path', type: 'string'),
        new OA\Property(property: 'per_page', type: 'integer'),
        new OA\Property(property: 'to', type: 'integer'),
        new OA\Property(property: 'total', type: 'number'),
    ],
)]
#[OA\Schema(
    schema: 'ReviewedPaymentMethod',
    type: 'object',
    properties: [
        new OA\Property(property: 'code', type: 'string', nullable: true),
        new OA\Property(property: 'created_at', type: 'string'),
        new OA\Property(property: 'deleted_at', type: 'string', nullable: true),
        new OA\Property(property: 'description', type: 'string', nullable: true),
        new OA\Property(property: 'id', type: 'integer'),
        new OA\Property(property: 'is_active', anyOf: [new OA\Schema(type: 'boolean'), new OA\Schema(type: 'integer')]),
        new OA\Property(property: 'name', type: 'string'),
        new OA\Property(property: 'store_id', type: 'integer'),
        new OA\Property(property: 'updated_at', type: 'string'),
    ],
)]
#[OA\Schema(
    schema: 'ReviewedProduct',
    type: 'object',
    properties: [
        new OA\Property(property: 'brand_id', type: 'integer'),
        new OA\Property(property: 'category_id', type: 'integer'),
        new OA\Property(property: 'created_at', type: 'string'),
        new OA\Property(property: 'deleted_at', type: 'string', nullable: true),
        new OA\Property(property: 'description', type: 'string', nullable: true),
        new OA\Property(property: 'id', type: 'integer'),
        new OA\Property(property: 'is_active', anyOf: [new OA\Schema(type: 'boolean'), new OA\Schema(type: 'integer')]),
        new OA\Property(property: 'name', type: 'string'),
        new OA\Property(property: 'store_id', type: 'integer'),
        new OA\Property(property: 'updated_at', type: 'string'),
    ],
)]
#[OA\Schema(
    schema: 'ReviewedShippingMethod',
    type: 'object',
    properties: [
        new OA\Property(property: 'cost', anyOf: [new OA\Schema(type: 'number'), new OA\Schema(type: 'string')]),
        new OA\Property(property: 'created_at', type: 'string'),
        new OA\Property(property: 'deleted_at', type: 'string', nullable: true),
        new OA\Property(property: 'estimated_days', type: 'integer'),
        new OA\Property(property: 'id', type: 'integer'),
        new OA\Property(property: 'name', type: 'string'),
        new OA\Property(property: 'store_id', type: 'integer'),
        new OA\Property(property: 'updated_at', type: 'string'),
    ],
)]
#[OA\Schema(
    schema: 'ReviewedSpecification',
    type: 'object',
    properties: [
        new OA\Property(property: 'created_at', type: 'string'),
        new OA\Property(property: 'deleted_at', type: 'string', nullable: true),
        new OA\Property(property: 'id', type: 'integer'),
        new OA\Property(property: 'name', type: 'string'),
        new OA\Property(property: 'store_id', type: 'integer'),
        new OA\Property(property: 'updated_at', type: 'string'),
    ],
)]
#[OA\Schema(
    schema: 'ReviewedUser',
    type: 'object',
    properties: [
        new OA\Property(property: 'branch_id', type: 'integer', nullable: true),
        new OA\Property(property: 'created_at', type: 'string'),
        new OA\Property(property: 'deleted_at', type: 'string', nullable: true),
        new OA\Property(property: 'email', type: 'string'),
        new OA\Property(property: 'email_verification_required', type: 'boolean'),
        new OA\Property(property: 'email_verified_at', type: 'string', nullable: true),
        new OA\Property(property: 'f_name', type: 'string'),
        new OA\Property(property: 'id', type: 'integer'),
        new OA\Property(property: 'l_name', type: 'string'),
        new OA\Property(property: 'phone', type: 'string', nullable: true),
        new OA\Property(property: 'phone_verified_at', type: 'string', nullable: true),
        new OA\Property(property: 'store_id', type: 'integer', nullable: true),
        new OA\Property(property: 'updated_at', type: 'string'),
    ],
)]
#[OA\Schema(
    schema: 'ReviewedUser2',
    type: 'object',
    properties: [
        new OA\Property(property: 'email', type: 'string'),
        new OA\Property(property: 'f_name', type: 'string'),
        new OA\Property(property: 'id', type: 'integer'),
        new OA\Property(property: 'l_name', type: 'string'),
    ],
)]
final class ReviewedSharedResponses {}
