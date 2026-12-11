<?php

namespace App\Http\Docs\Schemas;

use OpenApi\Attributes as OA;

// Success response schemas verified against Laravel HTTP fixtures on SQLite and PostgreSQL.
#[OA\Schema(
    schema: 'ReviewedAdminAddressIndex',
    type: 'object',
    properties: [
        new OA\Property(property: 'current_page', type: 'integer'),
        new OA\Property(
            property: 'data',
            type: 'array',
            items: new OA\Items(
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
                    new OA\Property(property: 'user', ref: '#/components/schemas/ReviewedUser'),
                    new OA\Property(property: 'user_id', type: 'integer'),
                ],
            ),
        ),
        new OA\Property(property: 'first_page_url', type: 'string'),
        new OA\Property(property: 'from', type: 'integer'),
        new OA\Property(property: 'last_page', type: 'integer'),
        new OA\Property(property: 'last_page_url', type: 'string'),
        new OA\Property(property: 'links', type: 'array', items: new OA\Items(ref: '#/components/schemas/ReviewedLinks')),
        new OA\Property(property: 'next_page_url', type: 'string', nullable: true),
        new OA\Property(property: 'path', type: 'string'),
        new OA\Property(property: 'per_page', type: 'integer'),
        new OA\Property(property: 'prev_page_url', type: 'string', nullable: true),
        new OA\Property(property: 'to', type: 'integer'),
        new OA\Property(property: 'total', type: 'number'),
    ],
    required: ['current_page', 'data', 'first_page_url', 'from', 'last_page', 'last_page_url', 'links', 'next_page_url', 'path', 'per_page', 'prev_page_url', 'to', 'total'],
)]
#[OA\Schema(
    schema: 'ReviewedAdminAddressShow',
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
        new OA\Property(property: 'user', ref: '#/components/schemas/ReviewedUser'),
        new OA\Property(property: 'user_id', type: 'integer'),
    ],
)]
#[OA\Schema(
    schema: 'ReviewedAdminAddressUpdate',
    type: 'object',
    properties: [
        new OA\Property(property: 'address', ref: '#/components/schemas/ReviewedAddress'),
        new OA\Property(property: 'message', type: 'string'),
    ],
)]
#[OA\Schema(
    schema: 'ReviewedAdminBrandIndex',
    type: 'object',
    properties: [
        new OA\Property(property: 'current_page', type: 'integer'),
        new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/ReviewedBrand')),
        new OA\Property(property: 'first_page_url', type: 'string'),
        new OA\Property(property: 'from', type: 'integer'),
        new OA\Property(property: 'last_page', type: 'integer'),
        new OA\Property(property: 'last_page_url', type: 'string'),
        new OA\Property(property: 'links', type: 'array', items: new OA\Items(ref: '#/components/schemas/ReviewedLinks')),
        new OA\Property(property: 'next_page_url', type: 'string', nullable: true),
        new OA\Property(property: 'path', type: 'string'),
        new OA\Property(property: 'per_page', type: 'integer'),
        new OA\Property(property: 'prev_page_url', type: 'string', nullable: true),
        new OA\Property(property: 'to', type: 'integer'),
        new OA\Property(property: 'total', type: 'number'),
    ],
    required: ['current_page', 'data', 'first_page_url', 'from', 'last_page', 'last_page_url', 'links', 'next_page_url', 'path', 'per_page', 'prev_page_url', 'to', 'total'],
)]
#[OA\Schema(
    schema: 'ReviewedAdminBrandShow',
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
    schema: 'ReviewedAdminBrandStore',
    type: 'object',
    properties: [
        new OA\Property(
            property: 'brand',
            type: 'object',
            properties: [
                new OA\Property(property: 'created_at', type: 'string'),
                new OA\Property(property: 'description', type: 'string'),
                new OA\Property(property: 'id', type: 'integer'),
                new OA\Property(property: 'name', type: 'string'),
                new OA\Property(property: 'store_id', type: 'integer'),
                new OA\Property(property: 'updated_at', type: 'string'),
            ],
        ),
        new OA\Property(property: 'message', type: 'string'),
    ],
)]
#[OA\Schema(
    schema: 'ReviewedAdminBrandUpdate',
    type: 'object',
    properties: [
        new OA\Property(property: 'brand', ref: '#/components/schemas/ReviewedBrand'),
        new OA\Property(property: 'message', type: 'string'),
    ],
)]
#[OA\Schema(
    schema: 'ReviewedAdminCartIndex',
    type: 'object',
    properties: [
        new OA\Property(
            property: 'data',
            type: 'array',
            items: new OA\Items(
                type: 'object',
                properties: [
                    new OA\Property(property: 'cart_id', type: 'integer'),
                    new OA\Property(
                        property: 'cartitems',
                        type: 'array',
                        items: new OA\Items(
                            type: 'object',
                            properties: [
                                new OA\Property(property: 'id', type: 'integer'),
                                new OA\Property(property: 'quantity', type: 'integer'),
                                new OA\Property(
                                    property: 'variant',
                                    type: 'object',
                                    properties: [
                                        new OA\Property(property: 'id', type: 'integer'),
                                        new OA\Property(property: 'in_stock', type: 'boolean'),
                                        new OA\Property(property: 'price', anyOf: [new OA\Schema(type: 'number'), new OA\Schema(type: 'string')]),
                                        new OA\Property(
                                            property: 'product',
                                            type: 'object',
                                            properties: [
                                                new OA\Property(property: 'id', type: 'integer'),
                                                new OA\Property(property: 'name', type: 'string'),
                                            ],
                                        ),
                                        new OA\Property(property: 'sku', type: 'string'),
                                        new OA\Property(property: 'variant_quantity', type: 'integer'),
                                    ],
                                ),
                            ],
                        ),
                    ),
                    new OA\Property(property: 'user', ref: '#/components/schemas/ReviewedUser2'),
                ],
            ),
        ),
        new OA\Property(property: 'links', ref: '#/components/schemas/ReviewedLinks2'),
        new OA\Property(property: 'meta', ref: '#/components/schemas/ReviewedMeta'),
    ],
    required: ['data', 'links', 'meta'],
)]
#[OA\Schema(
    schema: 'ReviewedAdminCategoryIndex',
    type: 'object',
    properties: [
        new OA\Property(property: 'current_page', type: 'integer'),
        new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/ReviewedBrand')),
        new OA\Property(property: 'first_page_url', type: 'string'),
        new OA\Property(property: 'from', type: 'integer'),
        new OA\Property(property: 'last_page', type: 'integer'),
        new OA\Property(property: 'last_page_url', type: 'string'),
        new OA\Property(property: 'links', type: 'array', items: new OA\Items(ref: '#/components/schemas/ReviewedLinks')),
        new OA\Property(property: 'next_page_url', type: 'string', nullable: true),
        new OA\Property(property: 'path', type: 'string'),
        new OA\Property(property: 'per_page', type: 'integer'),
        new OA\Property(property: 'prev_page_url', type: 'string', nullable: true),
        new OA\Property(property: 'to', type: 'integer'),
        new OA\Property(property: 'total', type: 'number'),
    ],
    required: ['current_page', 'data', 'first_page_url', 'from', 'last_page', 'last_page_url', 'links', 'next_page_url', 'path', 'per_page', 'prev_page_url', 'to', 'total'],
)]
#[OA\Schema(
    schema: 'ReviewedAdminCategoryShow',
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
    schema: 'ReviewedAdminCategoryStore',
    type: 'object',
    properties: [
        new OA\Property(
            property: 'category',
            type: 'object',
            properties: [
                new OA\Property(property: 'created_at', type: 'string'),
                new OA\Property(property: 'description', type: 'string'),
                new OA\Property(property: 'id', type: 'integer'),
                new OA\Property(property: 'name', type: 'string'),
                new OA\Property(property: 'store_id', type: 'integer'),
                new OA\Property(property: 'updated_at', type: 'string'),
            ],
        ),
        new OA\Property(property: 'message', type: 'string'),
    ],
)]
#[OA\Schema(
    schema: 'ReviewedAdminCommerceOverviewInvoke',
    type: 'object',
    properties: [
        new OA\Property(property: 'currency', type: 'string'),
        new OA\Property(
            property: 'metrics',
            type: 'object',
            properties: [
                new OA\Property(property: 'buyers', type: 'array', items: new OA\Items(type: 'integer')),
                new OA\Property(property: 'orders', type: 'array', items: new OA\Items(type: 'integer')),
                new OA\Property(property: 'sales', type: 'array', items: new OA\Items(type: 'string')),
                new OA\Property(property: 'verification', type: 'array', items: new OA\Items(type: 'integer', nullable: true)),
            ],
        ),
        new OA\Property(property: 'order_statuses', type: 'object', additionalProperties: new OA\AdditionalProperties(type: 'integer')),
        new OA\Property(property: 'period', type: 'string'),
        new OA\Property(
            property: 'recent_orders',
            type: 'array',
            items: new OA\Items(
                type: 'object',
                properties: [
                    new OA\Property(property: 'branch', type: 'string'),
                    new OA\Property(property: 'branch_id', type: 'integer'),
                    new OA\Property(property: 'created_at', type: 'string'),
                    new OA\Property(property: 'currency_code', type: 'string'),
                    new OA\Property(property: 'id', type: 'integer'),
                    new OA\Property(property: 'status', type: 'string'),
                    new OA\Property(property: 'store', type: 'string'),
                    new OA\Property(property: 'store_id', type: 'integer'),
                    new OA\Property(property: 'total', anyOf: [new OA\Schema(type: 'number'), new OA\Schema(type: 'string')]),
                    new OA\Property(property: 'total_local', anyOf: [new OA\Schema(type: 'number'), new OA\Schema(type: 'string')]),
                ],
            ),
        ),
        new OA\Property(
            property: 'series',
            type: 'array',
            items: new OA\Items(
                type: 'object',
                properties: [
                    new OA\Property(property: 'date', type: 'string'),
                    new OA\Property(property: 'orders', type: 'integer'),
                    new OA\Property(property: 'sales', type: 'string'),
                ],
            ),
        ),
        new OA\Property(property: 'timezone', type: 'string'),
        new OA\Property(
            property: 'top_products',
            type: 'array',
            items: new OA\Items(
                type: 'object',
                properties: [
                    new OA\Property(property: 'id', type: 'integer'),
                    new OA\Property(property: 'image', type: 'string', nullable: true),
                    new OA\Property(property: 'name', type: 'string'),
                    new OA\Property(property: 'units', type: 'integer'),
                ],
            ),
        ),
        new OA\Property(
            property: 'trends',
            type: 'object',
            properties: [
                new OA\Property(
                    property: 'buyers',
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'kind', type: 'string'),
                    ],
                ),
                new OA\Property(
                    property: 'orders',
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'kind', type: 'string'),
                        new OA\Property(property: 'percent', type: 'string'),
                    ],
                ),
                new OA\Property(
                    property: 'sales',
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'kind', type: 'string'),
                        new OA\Property(property: 'percent', type: 'string'),
                    ],
                ),
            ],
        ),
        new OA\Property(
            property: 'window',
            type: 'object',
            properties: [
                new OA\Property(property: 'from', type: 'string'),
                new OA\Property(property: 'previous_from', type: 'string'),
                new OA\Property(property: 'previous_to', type: 'string'),
                new OA\Property(property: 'to', type: 'string'),
            ],
        ),
    ],
)]
#[OA\Schema(
    schema: 'ReviewedAdminCurrencyHistory',
    type: 'object',
    properties: [
        new OA\Property(property: 'current_page', type: 'integer'),
        new OA\Property(
            property: 'data',
            type: 'array',
            items: new OA\Items(
                type: 'object',
                properties: [
                    new OA\Property(property: 'changed_by', ref: '#/components/schemas/ReviewedUser2'),
                    new OA\Property(property: 'created_at', type: 'string'),
                    new OA\Property(property: 'currency_id', type: 'integer'),
                    new OA\Property(property: 'id', type: 'integer'),
                    new OA\Property(property: 'new_rate', anyOf: [new OA\Schema(type: 'number'), new OA\Schema(type: 'string')]),
                    new OA\Property(property: 'old_rate', anyOf: [new OA\Schema(type: 'number'), new OA\Schema(type: 'string')]),
                    new OA\Property(property: 'store_id', type: 'integer'),
                    new OA\Property(property: 'updated_at', type: 'string'),
                ],
            ),
        ),
        new OA\Property(property: 'first_page_url', type: 'string'),
        new OA\Property(property: 'from', type: 'integer'),
        new OA\Property(property: 'last_page', type: 'integer'),
        new OA\Property(property: 'last_page_url', type: 'string'),
        new OA\Property(property: 'links', type: 'array', items: new OA\Items(ref: '#/components/schemas/ReviewedLinks')),
        new OA\Property(property: 'next_page_url', type: 'string', nullable: true),
        new OA\Property(property: 'path', type: 'string'),
        new OA\Property(property: 'per_page', type: 'integer'),
        new OA\Property(property: 'prev_page_url', type: 'string', nullable: true),
        new OA\Property(property: 'to', type: 'integer'),
        new OA\Property(property: 'total', type: 'number'),
    ],
    required: ['current_page', 'data', 'first_page_url', 'from', 'last_page', 'last_page_url', 'links', 'next_page_url', 'path', 'per_page', 'prev_page_url', 'to', 'total'],
)]
#[OA\Schema(
    schema: 'ReviewedAdminCurrencyIndex',
    type: 'object',
    properties: [
        new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/ReviewedCurrency')),
        new OA\Property(property: 'links', ref: '#/components/schemas/ReviewedLinks2'),
        new OA\Property(property: 'meta', ref: '#/components/schemas/ReviewedMeta'),
    ],
    required: ['data', 'links', 'meta'],
)]
#[OA\Schema(
    schema: 'ReviewedAdminCurrencyShow',
    type: 'object',
    properties: [
        new OA\Property(property: 'data', ref: '#/components/schemas/ReviewedCurrency'),
    ],
)]
#[OA\Schema(
    schema: 'ReviewedAdminCurrencyStore',
    type: 'object',
    properties: [
        new OA\Property(
            property: 'currency',
            type: 'object',
            properties: [
                new OA\Property(property: 'code', type: 'string'),
                new OA\Property(property: 'decimal_places', type: 'integer', nullable: true),
                new OA\Property(property: 'id', type: 'integer'),
                new OA\Property(property: 'is_active', type: 'boolean', nullable: true),
                new OA\Property(property: 'is_base', type: 'boolean'),
                new OA\Property(property: 'name', type: 'string'),
                new OA\Property(property: 'name_ar', type: 'string', nullable: true),
                new OA\Property(property: 'rate', type: 'string'),
                new OA\Property(property: 'symbol', type: 'string', nullable: true),
            ],
        ),
        new OA\Property(property: 'message', type: 'string'),
    ],
)]
#[OA\Schema(
    schema: 'ReviewedAdminCurrencyUpdate',
    type: 'object',
    properties: [
        new OA\Property(property: 'currency', ref: '#/components/schemas/ReviewedCurrency'),
        new OA\Property(property: 'message', type: 'string'),
    ],
)]
#[OA\Schema(
    schema: 'ReviewedAdminFulfillmentShipment',
    type: 'object',
    properties: [
        new OA\Property(property: 'carrier', type: 'string', nullable: true),
        new OA\Property(property: 'created_at', type: 'string'),
        new OA\Property(property: 'delivered_at', type: 'string', nullable: true),
        new OA\Property(property: 'estimated_delivery_date', type: 'string', nullable: true),
        new OA\Property(property: 'id', type: 'integer'),
        new OA\Property(property: 'out_for_delivery_at', type: 'string', nullable: true),
        new OA\Property(property: 'ready_at', type: 'string'),
        new OA\Property(property: 'sale_order_id', type: 'integer'),
        new OA\Property(property: 'shipped_at', type: 'string', nullable: true),
        new OA\Property(property: 'status', type: 'string'),
        new OA\Property(property: 'tracking_number', type: 'string', nullable: true),
        new OA\Property(property: 'updated_at', type: 'string'),
    ],
)]
#[OA\Schema(
    schema: 'ReviewedAdminFulfillmentUpdateReturn',
    type: 'object',
    properties: [
        new OA\Property(property: 'created_at', type: 'string'),
        new OA\Property(property: 'currency_code', type: 'string'),
        new OA\Property(property: 'id', type: 'integer'),
        new OA\Property(property: 'quantity', type: 'integer'),
        new OA\Property(property: 'reason', type: 'string'),
        new OA\Property(property: 'received_at', type: 'string', nullable: true),
        new OA\Property(property: 'refund_amount', type: 'string', nullable: true),
        new OA\Property(property: 'refund_reference', type: 'string', nullable: true),
        new OA\Property(property: 'refunded_at', type: 'string', nullable: true),
        new OA\Property(property: 'restocked', type: 'boolean'),
        new OA\Property(property: 'review_note', type: 'string', nullable: true),
        new OA\Property(property: 'reviewed_at', type: 'string'),
        new OA\Property(property: 'sale_order_id', type: 'integer'),
        new OA\Property(property: 'sale_order_item_id', type: 'integer'),
        new OA\Property(property: 'status', type: 'string'),
        new OA\Property(property: 'store_id', type: 'integer'),
        new OA\Property(property: 'updated_at', type: 'string'),
    ],
)]
#[OA\Schema(
    schema: 'ReviewedAdminInventoryIndex',
    type: 'object',
    properties: [
        new OA\Property(
            property: 'data',
            type: 'array',
            items: new OA\Items(
                type: 'object',
                properties: [
                    new OA\Property(property: 'id', type: 'integer'),
                    new OA\Property(
                        property: 'productvariant',
                        type: 'object',
                        properties: [
                            new OA\Property(
                                property: 'product',
                                type: 'object',
                                properties: [
                                    new OA\Property(property: 'id', type: 'integer'),
                                    new OA\Property(property: 'image_url', type: 'string'),
                                    new OA\Property(property: 'is_active', anyOf: [new OA\Schema(type: 'boolean'), new OA\Schema(type: 'integer')]),
                                    new OA\Property(property: 'name', type: 'string'),
                                ],
                            ),
                            new OA\Property(property: 'product_variant_id', type: 'integer'),
                            new OA\Property(property: 'sku', type: 'string'),
                        ],
                    ),
                    new OA\Property(property: 'quantity', type: 'integer'),
                ],
            ),
        ),
        new OA\Property(property: 'links', ref: '#/components/schemas/ReviewedLinks2'),
        new OA\Property(property: 'meta', ref: '#/components/schemas/ReviewedMeta'),
    ],
    required: ['data', 'links', 'meta'],
)]
#[OA\Schema(
    schema: 'ReviewedAdminInventoryInternalIssuance',
    type: 'object',
    properties: [
        new OA\Property(
            property: 'inventory',
            type: 'object',
            properties: [
                new OA\Property(property: 'branch_id', type: 'integer'),
                new OA\Property(property: 'created_at', type: 'string'),
                new OA\Property(property: 'id', type: 'integer'),
                new OA\Property(property: 'product_variant_id', type: 'integer'),
                new OA\Property(
                    property: 'productvariant',
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'created_at', type: 'string'),
                        new OA\Property(property: 'deleted_at', type: 'string', nullable: true),
                        new OA\Property(property: 'id', type: 'integer'),
                        new OA\Property(property: 'price', anyOf: [new OA\Schema(type: 'number'), new OA\Schema(type: 'string')]),
                        new OA\Property(property: 'product', ref: '#/components/schemas/ReviewedProduct'),
                        new OA\Property(property: 'product_id', type: 'integer'),
                        new OA\Property(property: 'sku', type: 'string'),
                        new OA\Property(property: 'store_id', type: 'integer'),
                        new OA\Property(property: 'updated_at', type: 'string'),
                    ],
                ),
                new OA\Property(property: 'quantity', type: 'integer'),
                new OA\Property(property: 'store_id', type: 'integer'),
                new OA\Property(property: 'updated_at', type: 'string'),
            ],
        ),
        new OA\Property(property: 'message', type: 'string'),
    ],
)]
#[OA\Schema(
    schema: 'ReviewedAdminInventoryShow',
    type: 'object',
    properties: [
        new OA\Property(property: 'branch_id', type: 'integer'),
        new OA\Property(property: 'created_at', type: 'string'),
        new OA\Property(property: 'id', type: 'integer'),
        new OA\Property(property: 'product_variant_id', type: 'integer'),
        new OA\Property(
            property: 'productvariant',
            type: 'object',
            properties: [
                new OA\Property(property: 'created_at', type: 'string'),
                new OA\Property(property: 'deleted_at', type: 'string', nullable: true),
                new OA\Property(property: 'id', type: 'integer'),
                new OA\Property(property: 'price', anyOf: [new OA\Schema(type: 'number'), new OA\Schema(type: 'string')]),
                new OA\Property(
                    property: 'product',
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'brand_id', type: 'integer'),
                        new OA\Property(property: 'category_id', type: 'integer'),
                        new OA\Property(property: 'created_at', type: 'string'),
                        new OA\Property(property: 'deleted_at', type: 'string', nullable: true),
                        new OA\Property(property: 'description', type: 'string', nullable: true),
                        new OA\Property(property: 'id', type: 'integer'),
                        new OA\Property(property: 'image_url', type: 'string', nullable: true),
                        new OA\Property(property: 'is_active', anyOf: [new OA\Schema(type: 'boolean'), new OA\Schema(type: 'integer')]),
                        new OA\Property(property: 'name', type: 'string'),
                        new OA\Property(property: 'store_id', type: 'integer'),
                        new OA\Property(
                            property: 'thumbnail',
                            type: 'object',
                            properties: [
                                new OA\Property(property: 'created_at', type: 'string'),
                                new OA\Property(property: 'deleted_at', type: 'string', nullable: true),
                                new OA\Property(property: 'id', type: 'integer'),
                                new OA\Property(property: 'is_primary', anyOf: [new OA\Schema(type: 'boolean'), new OA\Schema(type: 'integer')]),
                                new OA\Property(property: 'path', type: 'string'),
                                new OA\Property(property: 'product_id', type: 'integer'),
                                new OA\Property(property: 'store_id', type: 'integer'),
                                new OA\Property(property: 'updated_at', type: 'string'),
                            ],
                            nullable: true,
                        ),
                        new OA\Property(property: 'updated_at', type: 'string'),
                    ],
                ),
                new OA\Property(property: 'product_id', type: 'integer'),
                new OA\Property(property: 'sku', type: 'string'),
                new OA\Property(property: 'store_id', type: 'integer'),
                new OA\Property(property: 'updated_at', type: 'string'),
            ],
        ),
        new OA\Property(property: 'quantity', type: 'integer'),
        new OA\Property(property: 'store_id', type: 'integer'),
        new OA\Property(property: 'updated_at', type: 'string'),
    ],
)]
#[OA\Schema(
    schema: 'ReviewedAdminInventoryStore',
    type: 'object',
    properties: [
        new OA\Property(
            property: 'inventory',
            type: 'object',
            properties: [
                new OA\Property(property: 'branch_id', type: 'integer'),
                new OA\Property(property: 'created_at', type: 'string'),
                new OA\Property(property: 'id', type: 'integer'),
                new OA\Property(property: 'product_variant_id', type: 'integer'),
                new OA\Property(property: 'quantity', type: 'integer'),
                new OA\Property(property: 'store_id', type: 'integer'),
                new OA\Property(property: 'updated_at', type: 'string'),
            ],
        ),
        new OA\Property(property: 'message', type: 'string'),
    ],
)]
#[OA\Schema(
    schema: 'ReviewedAdminInventoryUpdate',
    type: 'object',
    properties: [
        new OA\Property(
            property: 'inventory',
            type: 'object',
            properties: [
                new OA\Property(property: 'branch_id', type: 'integer'),
                new OA\Property(property: 'created_at', type: 'string'),
                new OA\Property(property: 'id', type: 'integer'),
                new OA\Property(property: 'product_variant_id', type: 'integer'),
                new OA\Property(
                    property: 'productvariant',
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'created_at', type: 'string'),
                        new OA\Property(property: 'deleted_at', type: 'string', nullable: true),
                        new OA\Property(property: 'id', type: 'integer'),
                        new OA\Property(property: 'price', anyOf: [new OA\Schema(type: 'number'), new OA\Schema(type: 'string')]),
                        new OA\Property(property: 'product', ref: '#/components/schemas/ReviewedProduct'),
                        new OA\Property(property: 'product_id', type: 'integer'),
                        new OA\Property(property: 'sku', type: 'string'),
                        new OA\Property(property: 'store_id', type: 'integer'),
                        new OA\Property(property: 'updated_at', type: 'string'),
                    ],
                ),
                new OA\Property(property: 'quantity', type: 'integer'),
                new OA\Property(property: 'store_id', type: 'integer'),
                new OA\Property(property: 'updated_at', type: 'string'),
            ],
        ),
        new OA\Property(property: 'message', type: 'string'),
    ],
)]
#[OA\Schema(
    schema: 'ReviewedAdminInvoiceIndex',
    type: 'object',
    properties: [
        new OA\Property(property: 'current_page', type: 'integer'),
        new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/ReviewedInvoice')),
        new OA\Property(property: 'first_page_url', type: 'string'),
        new OA\Property(property: 'from', type: 'integer', nullable: true),
        new OA\Property(property: 'last_page', type: 'integer'),
        new OA\Property(property: 'last_page_url', type: 'string'),
        new OA\Property(property: 'links', type: 'array', items: new OA\Items(ref: '#/components/schemas/ReviewedLinks')),
        new OA\Property(property: 'next_page_url', type: 'string', nullable: true),
        new OA\Property(property: 'path', type: 'string'),
        new OA\Property(property: 'per_page', type: 'integer'),
        new OA\Property(property: 'prev_page_url', type: 'string', nullable: true),
        new OA\Property(property: 'to', type: 'integer', nullable: true),
        new OA\Property(property: 'total', type: 'number'),
    ],
    required: ['current_page', 'data', 'first_page_url', 'from', 'last_page', 'last_page_url', 'links', 'next_page_url', 'path', 'per_page', 'prev_page_url', 'to', 'total'],
)]
#[OA\Schema(
    schema: 'ReviewedAdminInvoiceShow',
    type: 'object',
    properties: [
        new OA\Property(property: 'branch_id', type: 'integer'),
        new OA\Property(property: 'created_at', type: 'string'),
        new OA\Property(property: 'id', type: 'integer'),
        new OA\Property(property: 'invoice_number', type: 'string'),
        new OA\Property(property: 'issued_at', type: 'string'),
        new OA\Property(
            property: 'sale_order',
            type: 'object',
            properties: [
                new OA\Property(property: 'address', ref: '#/components/schemas/ReviewedHistoricalAddress'),
                new OA\Property(property: 'address_id', type: 'integer'),
                new OA\Property(property: 'branch_id', type: 'integer'),
                new OA\Property(property: 'created_at', type: 'string'),
                new OA\Property(property: 'currency_code', type: 'string'),
                new OA\Property(property: 'deleted_at', type: 'string', nullable: true),
                new OA\Property(property: 'exchange_rate', anyOf: [new OA\Schema(type: 'number'), new OA\Schema(type: 'string')]),
                new OA\Property(property: 'id', type: 'integer'),
                new OA\Property(property: 'shipping_cost', anyOf: [new OA\Schema(type: 'number'), new OA\Schema(type: 'string')]),
                new OA\Property(property: 'shipping_cost_local', anyOf: [new OA\Schema(type: 'number', nullable: true), new OA\Schema(type: 'string')]),
                new OA\Property(property: 'shipping_method_id', type: 'integer'),
                new OA\Property(property: 'status', type: 'string'),
                new OA\Property(property: 'store_id', type: 'integer'),
                new OA\Property(property: 'total', anyOf: [new OA\Schema(type: 'number'), new OA\Schema(type: 'string')]),
                new OA\Property(property: 'total_local', anyOf: [new OA\Schema(type: 'number', nullable: true), new OA\Schema(type: 'string')]),
                new OA\Property(property: 'total_usd', anyOf: [new OA\Schema(type: 'number', nullable: true), new OA\Schema(type: 'string')]),
                new OA\Property(property: 'updated_at', type: 'string'),
                new OA\Property(property: 'user_id', type: 'integer'),
            ],
        ),
        new OA\Property(property: 'sale_order_id', type: 'integer'),
        new OA\Property(property: 'store_id', type: 'integer'),
        new OA\Property(property: 'updated_at', type: 'string'),
    ],
)]
#[OA\Schema(
    schema: 'ReviewedAdminManagerSessionInvoke',
    type: 'object',
    properties: [
        new OA\Property(
            property: 'branches',
            type: 'array',
            items: new OA\Items(
                type: 'object',
                properties: [
                    new OA\Property(property: 'id', type: 'integer'),
                    new OA\Property(property: 'name', type: 'string'),
                    new OA\Property(property: 'slug', type: 'string'),
                ],
            ),
        ),
        new OA\Property(property: 'permissions', type: 'array', items: new OA\Items(type: 'string')),
        new OA\Property(property: 'role', type: 'string'),
        new OA\Property(
            property: 'store',
            type: 'object',
            properties: [
                new OA\Property(property: 'id', type: 'integer'),
                new OA\Property(property: 'name', type: 'string'),
                new OA\Property(property: 'slug', type: 'string'),
            ],
        ),
        new OA\Property(property: 'user', ref: '#/components/schemas/ReviewedUser2'),
        new OA\Property(property: 'visa_sandbox', type: 'boolean'),
    ],
)]
#[OA\Schema(
    schema: 'ReviewedAdminOwnerSessionInvoke',
    type: 'object',
    properties: [
        new OA\Property(property: 'role', type: 'string'),
        new OA\Property(property: 'user', ref: '#/components/schemas/ReviewedUser2'),
        new OA\Property(property: 'visa_sandbox', type: 'boolean'),
    ],
)]
#[OA\Schema(
    schema: 'ReviewedAdminPaymentConfirmpayment',
    type: 'object',
    properties: [
        new OA\Property(
            property: 'data',
            type: 'object',
            properties: [
                new OA\Property(property: 'Payment_status', type: 'string'),
                new OA\Property(property: 'amount', anyOf: [new OA\Schema(type: 'number'), new OA\Schema(type: 'string')]),
                new OA\Property(property: 'amount_usd', anyOf: [new OA\Schema(type: 'number', nullable: true), new OA\Schema(type: 'string')]),
                new OA\Property(property: 'branch_id', type: 'integer'),
                new OA\Property(property: 'collected_by', type: 'integer'),
                new OA\Property(property: 'created_at', type: 'string'),
                new OA\Property(property: 'currency_code', type: 'string'),
                new OA\Property(property: 'exchange_rate', anyOf: [new OA\Schema(type: 'number'), new OA\Schema(type: 'string')]),
                new OA\Property(property: 'id', type: 'integer'),
                new OA\Property(property: 'paid_at', type: 'string'),
                new OA\Property(property: 'payment id', type: 'integer'),
                new OA\Property(
                    property: 'payment_method',
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'code', type: 'string', nullable: true),
                        new OA\Property(property: 'id', type: 'integer'),
                        new OA\Property(property: 'name', type: 'string'),
                    ],
                ),
                new OA\Property(property: 'required_amount', type: 'string'),
                new OA\Property(property: 'required_currency', type: 'string'),
                new OA\Property(
                    property: 'sale_order',
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'name user ', type: 'string'),
                        new OA\Property(property: 'sale_order id', type: 'integer'),
                        new OA\Property(property: 'status', type: 'string'),
                        new OA\Property(property: 'total_amount', anyOf: [new OA\Schema(type: 'number'), new OA\Schema(type: 'string')]),
                        new OA\Property(property: 'user_id', type: 'integer'),
                    ],
                ),
                new OA\Property(property: 'sale_order_id', type: 'integer'),
                new OA\Property(property: 'status', type: 'string'),
                new OA\Property(property: 'store_id', type: 'integer'),
                new OA\Property(property: 'total_amount', anyOf: [new OA\Schema(type: 'number'), new OA\Schema(type: 'string')]),
                new OA\Property(property: 'transfer_reference', type: 'string'),
                new OA\Property(property: 'verification_status', type: 'string'),
            ],
        ),
        new OA\Property(property: 'invoice', ref: '#/components/schemas/ReviewedInvoice'),
    ],
)]
#[OA\Schema(
    schema: 'ReviewedAdminPaymentMethosIndex',
    type: 'object',
    properties: [
        new OA\Property(property: 'current_page', type: 'integer'),
        new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/ReviewedPaymentMethod')),
        new OA\Property(property: 'first_page_url', type: 'string'),
        new OA\Property(property: 'from', type: 'integer'),
        new OA\Property(property: 'last_page', type: 'integer'),
        new OA\Property(property: 'last_page_url', type: 'string'),
        new OA\Property(property: 'links', type: 'array', items: new OA\Items(ref: '#/components/schemas/ReviewedLinks')),
        new OA\Property(property: 'next_page_url', type: 'string', nullable: true),
        new OA\Property(property: 'path', type: 'string'),
        new OA\Property(property: 'per_page', type: 'integer'),
        new OA\Property(property: 'prev_page_url', type: 'string', nullable: true),
        new OA\Property(property: 'to', type: 'integer'),
        new OA\Property(property: 'total', type: 'number'),
    ],
    required: ['current_page', 'data', 'first_page_url', 'from', 'last_page', 'last_page_url', 'links', 'next_page_url', 'path', 'per_page', 'prev_page_url', 'to', 'total'],
)]
#[OA\Schema(
    schema: 'ReviewedAdminPaymentMethosShow',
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
    schema: 'ReviewedAdminPaymentMethosStore',
    type: 'object',
    properties: [
        new OA\Property(property: '0', type: 'string'),
        new OA\Property(
            property: 'methods',
            type: 'object',
            properties: [
                new OA\Property(property: 'created_at', type: 'string'),
                new OA\Property(property: 'id', type: 'integer'),
                new OA\Property(property: 'is_active', type: 'boolean'),
                new OA\Property(property: 'name', type: 'string'),
                new OA\Property(property: 'store_id', type: 'integer'),
                new OA\Property(property: 'updated_at', type: 'string'),
            ],
        ),
    ],
)]
#[OA\Schema(
    schema: 'ReviewedAdminPaymentMethosUpdate',
    type: 'object',
    properties: [
        new OA\Property(property: 'message', type: 'string'),
        new OA\Property(property: 'pay meth', ref: '#/components/schemas/ReviewedPaymentMethod'),
    ],
)]
#[OA\Schema(
    schema: 'ReviewedAdminProductImagesStore',
    type: 'object',
    properties: [
        new OA\Property(
            property: 'image',
            type: 'object',
            properties: [
                new OA\Property(property: 'created_at', type: 'string'),
                new OA\Property(property: 'id', type: 'integer'),
                new OA\Property(property: 'is_primary', type: 'boolean'),
                new OA\Property(property: 'path', type: 'string'),
                new OA\Property(property: 'product_id', type: 'integer'),
                new OA\Property(property: 'store_id', type: 'integer'),
                new OA\Property(property: 'updated_at', type: 'string'),
            ],
        ),
        new OA\Property(property: 'message', type: 'string'),
    ],
)]
#[OA\Schema(
    schema: 'ReviewedAdminProductIndex',
    type: 'object',
    properties: [
        new OA\Property(
            property: 'data',
            type: 'array',
            items: new OA\Items(
                type: 'object',
                properties: [
                    new OA\Property(
                        property: 'brand',
                        type: 'object',
                        properties: [
                            new OA\Property(property: 'is_active', anyOf: [new OA\Schema(type: 'boolean'), new OA\Schema(type: 'integer')]),
                            new OA\Property(property: 'name', type: 'string'),
                        ],
                    ),
                    new OA\Property(
                        property: 'category',
                        type: 'object',
                        properties: [
                            new OA\Property(property: 'is_active', anyOf: [new OA\Schema(type: 'boolean'), new OA\Schema(type: 'integer')]),
                            new OA\Property(property: 'name', type: 'string'),
                        ],
                    ),
                    new OA\Property(property: 'image_url', type: 'string', nullable: true),
                    new OA\Property(property: 'is_active', anyOf: [new OA\Schema(type: 'boolean'), new OA\Schema(type: 'integer')]),
                    new OA\Property(property: 'name', type: 'string'),
                    new OA\Property(property: 'product id', type: 'integer'),
                ],
            ),
        ),
        new OA\Property(property: 'links', ref: '#/components/schemas/ReviewedLinks2'),
        new OA\Property(property: 'meta', ref: '#/components/schemas/ReviewedMeta'),
    ],
    required: ['data', 'links', 'meta'],
)]
#[OA\Schema(
    schema: 'ReviewedAdminProductShow',
    type: 'object',
    properties: [
        new OA\Property(property: 'brand', ref: '#/components/schemas/ReviewedBrand'),
        new OA\Property(property: 'brand_id', type: 'integer'),
        new OA\Property(property: 'category', ref: '#/components/schemas/ReviewedCategory'),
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
    schema: 'ReviewedAdminProductStore',
    type: 'object',
    properties: [
        new OA\Property(property: 'message', type: 'string'),
        new OA\Property(
            property: 'product',
            type: 'object',
            properties: [
                new OA\Property(property: 'brand', ref: '#/components/schemas/ReviewedBrand'),
                new OA\Property(property: 'brand_id', type: 'integer'),
                new OA\Property(property: 'category', ref: '#/components/schemas/ReviewedCategory'),
                new OA\Property(property: 'category_id', type: 'integer'),
                new OA\Property(property: 'created_at', type: 'string'),
                new OA\Property(property: 'description', type: 'string'),
                new OA\Property(property: 'id', type: 'integer'),
                new OA\Property(property: 'name', type: 'string'),
                new OA\Property(property: 'store_id', type: 'integer'),
                new OA\Property(property: 'updated_at', type: 'string'),
            ],
        ),
    ],
)]
#[OA\Schema(
    schema: 'ReviewedAdminProductUpdate',
    type: 'object',
    properties: [
        new OA\Property(property: 'message', type: 'string'),
        new OA\Property(
            property: 'product',
            type: 'object',
            properties: [
                new OA\Property(property: 'brand', ref: '#/components/schemas/ReviewedBrand'),
                new OA\Property(property: 'brand_id', type: 'integer'),
                new OA\Property(property: 'category', ref: '#/components/schemas/ReviewedCategory'),
                new OA\Property(property: 'category_id', type: 'integer'),
                new OA\Property(property: 'created_at', type: 'string'),
                new OA\Property(property: 'deleted_at', type: 'string', nullable: true),
                new OA\Property(property: 'description', type: 'string'),
                new OA\Property(property: 'id', type: 'integer'),
                new OA\Property(property: 'is_active', anyOf: [new OA\Schema(type: 'boolean'), new OA\Schema(type: 'integer')]),
                new OA\Property(property: 'name', type: 'string'),
                new OA\Property(property: 'store_id', type: 'integer'),
                new OA\Property(property: 'updated_at', type: 'string'),
            ],
        ),
    ],
)]
#[OA\Schema(
    schema: 'ReviewedAdminProductVariantsIndex',
    type: 'object',
    properties: [
        new OA\Property(
            property: 'data',
            type: 'array',
            items: new OA\Items(
                type: 'object',
                properties: [
                    new OA\Property(property: 'available_quantity', type: 'integer', nullable: true),
                    new OA\Property(property: 'currency', type: 'string'),
                    new OA\Property(property: 'id', type: 'integer'),
                    new OA\Property(property: 'in_stock', type: 'boolean'),
                    new OA\Property(property: 'price', anyOf: [new OA\Schema(type: 'number'), new OA\Schema(type: 'string')]),
                    new OA\Property(
                        property: 'price_money',
                        type: 'object',
                        properties: [
                            new OA\Property(property: 'local', ref: '#/components/schemas/ReviewedLocal'),
                            new OA\Property(property: 'usd', type: 'number'),
                        ],
                    ),
                    new OA\Property(
                        property: 'product',
                        type: 'object',
                        properties: [
                            new OA\Property(property: 'category_id', type: 'integer'),
                            new OA\Property(property: 'description', type: 'string', nullable: true),
                            new OA\Property(property: 'id', type: 'integer'),
                            new OA\Property(property: 'image_url', type: 'string', nullable: true),
                            new OA\Property(property: 'is_active', anyOf: [new OA\Schema(type: 'boolean'), new OA\Schema(type: 'integer')]),
                            new OA\Property(property: 'name', type: 'string'),
                        ],
                    ),
                    new OA\Property(property: 'quantity', type: 'integer'),
                    new OA\Property(property: 'sku', type: 'string'),
                ],
            ),
        ),
        new OA\Property(property: 'links', ref: '#/components/schemas/ReviewedLinks2'),
        new OA\Property(property: 'meta', ref: '#/components/schemas/ReviewedMeta'),
    ],
    required: ['data', 'links', 'meta'],
)]
#[OA\Schema(
    schema: 'ReviewedAdminProductVariantsShow',
    type: 'object',
    properties: [
        new OA\Property(property: 'created_at', type: 'string'),
        new OA\Property(property: 'deleted_at', type: 'string', nullable: true),
        new OA\Property(property: 'id', type: 'integer'),
        new OA\Property(property: 'price', anyOf: [new OA\Schema(type: 'number'), new OA\Schema(type: 'string')]),
        new OA\Property(property: 'product', ref: '#/components/schemas/ReviewedProduct'),
        new OA\Property(property: 'product_id', type: 'integer'),
        new OA\Property(property: 'sku', type: 'string'),
        new OA\Property(property: 'store_id', type: 'integer'),
        new OA\Property(property: 'updated_at', type: 'string'),
    ],
)]
#[OA\Schema(
    schema: 'ReviewedAdminProductVariantsStore',
    type: 'object',
    properties: [
        new OA\Property(property: 'message', type: 'string'),
        new OA\Property(
            property: 'variant',
            type: 'object',
            properties: [
                new OA\Property(property: 'created_at', type: 'string'),
                new OA\Property(property: 'id', type: 'integer'),
                new OA\Property(property: 'price', type: 'string'),
                new OA\Property(
                    property: 'product',
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'brand_id', type: 'integer'),
                        new OA\Property(property: 'category_id', type: 'integer'),
                        new OA\Property(property: 'created_at', type: 'string'),
                        new OA\Property(property: 'deleted_at', type: 'string', nullable: true),
                        new OA\Property(property: 'description', type: 'string'),
                        new OA\Property(property: 'id', type: 'integer'),
                        new OA\Property(property: 'is_active', anyOf: [new OA\Schema(type: 'boolean'), new OA\Schema(type: 'integer')]),
                        new OA\Property(property: 'name', type: 'string'),
                        new OA\Property(property: 'store_id', type: 'integer'),
                        new OA\Property(property: 'updated_at', type: 'string'),
                    ],
                ),
                new OA\Property(property: 'product_id', type: 'integer'),
                new OA\Property(property: 'sku', type: 'string'),
                new OA\Property(property: 'store_id', type: 'integer'),
                new OA\Property(property: 'updated_at', type: 'string'),
            ],
        ),
    ],
)]
#[OA\Schema(
    schema: 'ReviewedAdminProductVariantsUpdate',
    type: 'object',
    properties: [
        new OA\Property(property: 'message', type: 'string'),
        new OA\Property(
            property: 'variant',
            type: 'object',
            properties: [
                new OA\Property(property: 'created_at', type: 'string'),
                new OA\Property(property: 'deleted_at', type: 'string', nullable: true),
                new OA\Property(property: 'id', type: 'integer'),
                new OA\Property(property: 'price', type: 'string'),
                new OA\Property(
                    property: 'product',
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'brand_id', type: 'integer'),
                        new OA\Property(property: 'category_id', type: 'integer'),
                        new OA\Property(property: 'created_at', type: 'string'),
                        new OA\Property(property: 'deleted_at', type: 'string', nullable: true),
                        new OA\Property(property: 'description', type: 'string'),
                        new OA\Property(property: 'id', type: 'integer'),
                        new OA\Property(property: 'is_active', anyOf: [new OA\Schema(type: 'boolean'), new OA\Schema(type: 'integer')]),
                        new OA\Property(property: 'name', type: 'string'),
                        new OA\Property(property: 'store_id', type: 'integer'),
                        new OA\Property(property: 'updated_at', type: 'string'),
                    ],
                ),
                new OA\Property(property: 'product_id', type: 'integer'),
                new OA\Property(property: 'sku', type: 'string'),
                new OA\Property(property: 'store_id', type: 'integer'),
                new OA\Property(property: 'updated_at', type: 'string'),
            ],
        ),
    ],
)]
#[OA\Schema(
    schema: 'ReviewedAdminSaleOrdersCancelOrder',
    type: 'object',
    properties: [
        new OA\Property(property: 'message', type: 'string'),
        new OA\Property(
            property: 'order',
            type: 'object',
            properties: [
                new OA\Property(property: 'address_id', type: 'integer'),
                new OA\Property(property: 'branch_id', type: 'integer'),
                new OA\Property(property: 'created_at', type: 'string'),
                new OA\Property(property: 'currency_code', type: 'string'),
                new OA\Property(property: 'deleted_at', type: 'string', nullable: true),
                new OA\Property(property: 'exchange_rate', anyOf: [new OA\Schema(type: 'number'), new OA\Schema(type: 'string')]),
                new OA\Property(property: 'id', type: 'integer'),
                new OA\Property(
                    property: 'payment',
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'amount', anyOf: [new OA\Schema(type: 'number'), new OA\Schema(type: 'string')]),
                        new OA\Property(property: 'amount_usd', anyOf: [new OA\Schema(type: 'number'), new OA\Schema(type: 'string')]),
                        new OA\Property(property: 'branch_id', type: 'integer'),
                        new OA\Property(property: 'collected_by', type: 'integer', nullable: true),
                        new OA\Property(property: 'created_at', type: 'string'),
                        new OA\Property(property: 'currency_code', type: 'string'),
                        new OA\Property(property: 'deleted_at', type: 'string', nullable: true),
                        new OA\Property(property: 'exchange_rate', anyOf: [new OA\Schema(type: 'number'), new OA\Schema(type: 'string')]),
                        new OA\Property(property: 'id', type: 'integer'),
                        new OA\Property(property: 'merchant_reference', type: 'string', nullable: true),
                        new OA\Property(property: 'paid_at', type: 'string', nullable: true),
                        new OA\Property(property: 'payment_method_id', type: 'integer'),
                        new OA\Property(property: 'sale_order_id', type: 'integer'),
                        new OA\Property(property: 'status', type: 'string'),
                        new OA\Property(property: 'store_id', type: 'integer'),
                        new OA\Property(property: 'transfer_reference', type: 'string', nullable: true),
                        new OA\Property(property: 'updated_at', type: 'string'),
                    ],
                    nullable: true,
                ),
                new OA\Property(
                    property: 'sale_order_items',
                    type: 'array',
                    items: new OA\Items(
                        type: 'object',
                        properties: [
                            new OA\Property(property: 'created_at', type: 'string'),
                            new OA\Property(property: 'currency_code', type: 'string', nullable: true),
                            new OA\Property(property: 'exchange_rate', anyOf: [new OA\Schema(type: 'number', nullable: true), new OA\Schema(type: 'string')]),
                            new OA\Property(property: 'id', type: 'integer'),
                            new OA\Property(property: 'product_name', type: 'string'),
                            new OA\Property(property: 'product_variant_id', type: 'integer'),
                            new OA\Property(property: 'quantity', type: 'integer'),
                            new OA\Property(property: 'sale_order_id', type: 'integer'),
                            new OA\Property(property: 'sku', type: 'string'),
                            new OA\Property(property: 'store_id', type: 'integer'),
                            new OA\Property(property: 'unit_price', anyOf: [new OA\Schema(type: 'number'), new OA\Schema(type: 'string')]),
                            new OA\Property(property: 'unit_price_local', anyOf: [new OA\Schema(type: 'number', nullable: true), new OA\Schema(type: 'string')]),
                            new OA\Property(property: 'updated_at', type: 'string'),
                        ],
                    ),
                ),
                new OA\Property(
                    property: 'shipment',
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'carrier', type: 'string', nullable: true),
                        new OA\Property(property: 'created_at', type: 'string'),
                        new OA\Property(property: 'delivered_at', type: 'string', nullable: true),
                        new OA\Property(property: 'estimated_delivery_date', type: 'string', nullable: true),
                        new OA\Property(property: 'id', type: 'integer'),
                        new OA\Property(property: 'out_for_delivery_at', type: 'string', nullable: true),
                        new OA\Property(property: 'ready_at', type: 'string', nullable: true),
                        new OA\Property(property: 'sale_order_id', type: 'integer'),
                        new OA\Property(property: 'shipped_at', type: 'string', nullable: true),
                        new OA\Property(property: 'status', type: 'string'),
                        new OA\Property(property: 'tracking_number', type: 'string', nullable: true),
                        new OA\Property(property: 'updated_at', type: 'string'),
                    ],
                    nullable: true,
                ),
                new OA\Property(property: 'shipping_cost', anyOf: [new OA\Schema(type: 'number'), new OA\Schema(type: 'string')]),
                new OA\Property(property: 'shipping_cost_local', anyOf: [new OA\Schema(type: 'number', nullable: true), new OA\Schema(type: 'string')]),
                new OA\Property(property: 'shipping_method_id', type: 'integer'),
                new OA\Property(property: 'status', type: 'string'),
                new OA\Property(property: 'store_id', type: 'integer'),
                new OA\Property(property: 'total', anyOf: [new OA\Schema(type: 'number'), new OA\Schema(type: 'string')]),
                new OA\Property(property: 'total_local', anyOf: [new OA\Schema(type: 'number', nullable: true), new OA\Schema(type: 'string')]),
                new OA\Property(property: 'total_usd', anyOf: [new OA\Schema(type: 'number', nullable: true), new OA\Schema(type: 'string')]),
                new OA\Property(property: 'updated_at', type: 'string'),
                new OA\Property(property: 'user_id', type: 'integer'),
            ],
        ),
    ],
)]
#[OA\Schema(
    schema: 'ReviewedAdminSaleOrdersIndex',
    type: 'object',
    properties: [
        new OA\Property(property: 'current_page', type: 'integer'),
        new OA\Property(
            property: 'data',
            type: 'array',
            items: new OA\Items(
                type: 'object',
                properties: [
                    new OA\Property(property: 'address', ref: '#/components/schemas/ReviewedHistoricalAddress'),
                    new OA\Property(property: 'address_id', type: 'integer'),
                    new OA\Property(property: 'branch_id', type: 'integer'),
                    new OA\Property(property: 'created_at', type: 'string'),
                    new OA\Property(property: 'currency_code', type: 'string'),
                    new OA\Property(property: 'deleted_at', type: 'string', nullable: true),
                    new OA\Property(property: 'exchange_rate', anyOf: [new OA\Schema(type: 'number'), new OA\Schema(type: 'string')]),
                    new OA\Property(property: 'id', type: 'integer'),
                    new OA\Property(
                        property: 'shipment',
                        type: 'object',
                        properties: [
                            new OA\Property(property: 'carrier', type: 'string', nullable: true),
                            new OA\Property(property: 'created_at', type: 'string'),
                            new OA\Property(property: 'delivered_at', type: 'string', nullable: true),
                            new OA\Property(property: 'estimated_delivery_date', type: 'string', nullable: true),
                            new OA\Property(property: 'id', type: 'integer'),
                            new OA\Property(property: 'out_for_delivery_at', type: 'string', nullable: true),
                            new OA\Property(property: 'ready_at', type: 'string', nullable: true),
                            new OA\Property(property: 'sale_order_id', type: 'integer'),
                            new OA\Property(property: 'shipped_at', type: 'string', nullable: true),
                            new OA\Property(property: 'status', type: 'string'),
                            new OA\Property(property: 'tracking_number', type: 'string', nullable: true),
                            new OA\Property(property: 'updated_at', type: 'string'),
                        ],
                        nullable: true,
                    ),
                    new OA\Property(property: 'shipping_cost', anyOf: [new OA\Schema(type: 'number'), new OA\Schema(type: 'string')]),
                    new OA\Property(property: 'shipping_cost_local', anyOf: [new OA\Schema(type: 'number'), new OA\Schema(type: 'string')]),
                    new OA\Property(property: 'shipping_method', ref: '#/components/schemas/ReviewedShippingMethod'),
                    new OA\Property(property: 'shipping_method_id', type: 'integer'),
                    new OA\Property(property: 'status', type: 'string'),
                    new OA\Property(property: 'store_id', type: 'integer'),
                    new OA\Property(property: 'total', anyOf: [new OA\Schema(type: 'number'), new OA\Schema(type: 'string')]),
                    new OA\Property(property: 'total_local', anyOf: [new OA\Schema(type: 'number'), new OA\Schema(type: 'string')]),
                    new OA\Property(property: 'total_usd', anyOf: [new OA\Schema(type: 'number', nullable: true), new OA\Schema(type: 'string')]),
                    new OA\Property(property: 'updated_at', type: 'string'),
                    new OA\Property(property: 'user', ref: '#/components/schemas/ReviewedUser'),
                    new OA\Property(property: 'user_id', type: 'integer'),
                ],
            ),
        ),
        new OA\Property(property: 'first_page_url', type: 'string'),
        new OA\Property(property: 'from', type: 'integer', nullable: true),
        new OA\Property(property: 'last_page', type: 'integer'),
        new OA\Property(property: 'last_page_url', type: 'string'),
        new OA\Property(property: 'links', type: 'array', items: new OA\Items(ref: '#/components/schemas/ReviewedLinks')),
        new OA\Property(property: 'next_page_url', type: 'string', nullable: true),
        new OA\Property(property: 'path', type: 'string'),
        new OA\Property(property: 'per_page', type: 'integer'),
        new OA\Property(property: 'prev_page_url', type: 'string', nullable: true),
        new OA\Property(property: 'to', type: 'integer', nullable: true),
        new OA\Property(property: 'total', type: 'number'),
    ],
    required: ['current_page', 'data', 'first_page_url', 'from', 'last_page', 'last_page_url', 'links', 'next_page_url', 'path', 'per_page', 'prev_page_url', 'to', 'total'],
)]
#[OA\Schema(
    schema: 'ReviewedAdminSaleOrdersShow',
    type: 'object',
    properties: [
        new OA\Property(property: 'address', ref: '#/components/schemas/ReviewedHistoricalAddress'),
        new OA\Property(property: 'address_id', type: 'integer'),
        new OA\Property(property: 'branch_id', type: 'integer'),
        new OA\Property(property: 'can_cancel', type: 'boolean'),
        new OA\Property(property: 'can_ship', type: 'boolean'),
        new OA\Property(property: 'created_at', type: 'string'),
        new OA\Property(property: 'currency_code', type: 'string'),
        new OA\Property(property: 'deleted_at', type: 'string', nullable: true),
        new OA\Property(property: 'exchange_rate', anyOf: [new OA\Schema(type: 'number'), new OA\Schema(type: 'string')]),
        new OA\Property(property: 'id', type: 'integer'),
        new OA\Property(property: 'invoice', anyOf: [new OA\Schema(ref: '#/components/schemas/ReviewedInvoice'), new OA\Schema(type: 'string', nullable: true, enum: [null])]),
        new OA\Property(
            property: 'payment',
            type: 'object',
            properties: [
                new OA\Property(property: 'amount', anyOf: [new OA\Schema(type: 'number'), new OA\Schema(type: 'string')]),
                new OA\Property(property: 'amount_usd', anyOf: [new OA\Schema(type: 'number'), new OA\Schema(type: 'string')]),
                new OA\Property(property: 'branch_id', type: 'integer'),
                new OA\Property(property: 'collected_by', type: 'integer', nullable: true),
                new OA\Property(property: 'created_at', type: 'string'),
                new OA\Property(property: 'currency_code', type: 'string'),
                new OA\Property(property: 'deleted_at', type: 'string', nullable: true),
                new OA\Property(property: 'exchange_rate', anyOf: [new OA\Schema(type: 'number'), new OA\Schema(type: 'string')]),
                new OA\Property(property: 'id', type: 'integer'),
                new OA\Property(property: 'merchant_reference', type: 'string', nullable: true),
                new OA\Property(property: 'paid_at', type: 'string', nullable: true),
                new OA\Property(property: 'payment_method_id', type: 'integer'),
                new OA\Property(property: 'sale_order_id', type: 'integer'),
                new OA\Property(property: 'status', type: 'string'),
                new OA\Property(property: 'store_id', type: 'integer'),
                new OA\Property(property: 'transfer_reference', type: 'string', nullable: true),
                new OA\Property(property: 'updated_at', type: 'string'),
            ],
        ),
        new OA\Property(
            property: 'returns',
            type: 'array',
            items: new OA\Items(
                type: 'object',
                properties: [
                    new OA\Property(property: 'created_at', type: 'string'),
                    new OA\Property(property: 'currency_code', type: 'string'),
                    new OA\Property(property: 'id', type: 'integer'),
                    new OA\Property(property: 'quantity', type: 'integer'),
                    new OA\Property(property: 'reason', type: 'string'),
                    new OA\Property(property: 'received_at', type: 'string', nullable: true),
                    new OA\Property(property: 'refund_amount', type: 'string', nullable: true),
                    new OA\Property(property: 'refund_reference', type: 'string', nullable: true),
                    new OA\Property(property: 'refunded_at', type: 'string', nullable: true),
                    new OA\Property(property: 'restocked', type: 'boolean'),
                    new OA\Property(property: 'review_note', type: 'string', nullable: true),
                    new OA\Property(property: 'reviewed_at', type: 'string', nullable: true),
                    new OA\Property(property: 'sale_order_id', type: 'integer'),
                    new OA\Property(property: 'sale_order_item_id', type: 'integer'),
                    new OA\Property(property: 'status', type: 'string'),
                    new OA\Property(property: 'store_id', type: 'integer'),
                    new OA\Property(property: 'updated_at', type: 'string'),
                ],
            ),
        ),
        new OA\Property(
            property: 'sale_order_items',
            type: 'array',
            items: new OA\Items(
                type: 'object',
                properties: [
                    new OA\Property(property: 'created_at', type: 'string'),
                    new OA\Property(property: 'currency_code', type: 'string'),
                    new OA\Property(property: 'exchange_rate', anyOf: [new OA\Schema(type: 'number'), new OA\Schema(type: 'string')]),
                    new OA\Property(property: 'id', type: 'integer'),
                    new OA\Property(property: 'product_name', type: 'string'),
                    new OA\Property(property: 'product_variant_id', type: 'integer'),
                    new OA\Property(property: 'quantity', type: 'integer'),
                    new OA\Property(property: 'sale_order_id', type: 'integer'),
                    new OA\Property(property: 'sku', type: 'string'),
                    new OA\Property(property: 'store_id', type: 'integer'),
                    new OA\Property(property: 'unit_price', anyOf: [new OA\Schema(type: 'number'), new OA\Schema(type: 'string')]),
                    new OA\Property(property: 'unit_price_local', anyOf: [new OA\Schema(type: 'number'), new OA\Schema(type: 'string')]),
                    new OA\Property(property: 'updated_at', type: 'string'),
                ],
            ),
        ),
        new OA\Property(
            property: 'shipment',
            type: 'object',
            properties: [
                new OA\Property(property: 'carrier', type: 'string'),
                new OA\Property(property: 'created_at', type: 'string'),
                new OA\Property(property: 'delivered_at', type: 'string'),
                new OA\Property(property: 'estimated_delivery_date', type: 'string'),
                new OA\Property(property: 'id', type: 'integer'),
                new OA\Property(property: 'out_for_delivery_at', type: 'string'),
                new OA\Property(property: 'ready_at', type: 'string'),
                new OA\Property(property: 'sale_order_id', type: 'integer'),
                new OA\Property(property: 'shipped_at', type: 'string'),
                new OA\Property(property: 'status', type: 'string'),
                new OA\Property(property: 'tracking_number', type: 'string'),
                new OA\Property(property: 'updated_at', type: 'string'),
            ],
            nullable: true,
        ),
        new OA\Property(property: 'shipment_status', type: 'string'),
        new OA\Property(property: 'shipping_cost', anyOf: [new OA\Schema(type: 'number'), new OA\Schema(type: 'string')]),
        new OA\Property(property: 'shipping_cost_local', anyOf: [new OA\Schema(type: 'number'), new OA\Schema(type: 'string')]),
        new OA\Property(property: 'shipping_method', ref: '#/components/schemas/ReviewedShippingMethod'),
        new OA\Property(property: 'shipping_method_id', type: 'integer'),
        new OA\Property(property: 'status', type: 'string'),
        new OA\Property(property: 'store_id', type: 'integer'),
        new OA\Property(property: 'total', anyOf: [new OA\Schema(type: 'number'), new OA\Schema(type: 'string')]),
        new OA\Property(property: 'total_local', anyOf: [new OA\Schema(type: 'number'), new OA\Schema(type: 'string')]),
        new OA\Property(property: 'total_usd', anyOf: [new OA\Schema(type: 'number'), new OA\Schema(type: 'string')]),
        new OA\Property(property: 'updated_at', type: 'string'),
        new OA\Property(
            property: 'user',
            type: 'object',
            properties: [
                new OA\Property(property: 'f_name', type: 'string'),
                new OA\Property(property: 'id', type: 'integer'),
                new OA\Property(property: 'l_name', type: 'string'),
            ],
        ),
        new OA\Property(property: 'user_id', type: 'integer'),
    ],
)]
#[OA\Schema(
    schema: 'ReviewedAdminShippingMethodsIndex',
    type: 'object',
    properties: [
        new OA\Property(property: 'current_page', type: 'integer'),
        new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/ReviewedShippingMethod')),
        new OA\Property(property: 'first_page_url', type: 'string'),
        new OA\Property(property: 'from', type: 'integer'),
        new OA\Property(property: 'last_page', type: 'integer'),
        new OA\Property(property: 'last_page_url', type: 'string'),
        new OA\Property(property: 'links', type: 'array', items: new OA\Items(ref: '#/components/schemas/ReviewedLinks')),
        new OA\Property(property: 'next_page_url', type: 'string', nullable: true),
        new OA\Property(property: 'path', type: 'string'),
        new OA\Property(property: 'per_page', type: 'integer'),
        new OA\Property(property: 'prev_page_url', type: 'string', nullable: true),
        new OA\Property(property: 'to', type: 'integer'),
        new OA\Property(property: 'total', type: 'number'),
    ],
    required: ['current_page', 'data', 'first_page_url', 'from', 'last_page', 'last_page_url', 'links', 'next_page_url', 'path', 'per_page', 'prev_page_url', 'to', 'total'],
)]
#[OA\Schema(
    schema: 'ReviewedAdminShippingMethodsShow',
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
    schema: 'ReviewedAdminSpecificationsIndex',
    type: 'object',
    properties: [
        new OA\Property(property: 'current_page', type: 'integer'),
        new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/ReviewedSpecification')),
        new OA\Property(property: 'first_page_url', type: 'string'),
        new OA\Property(property: 'from', type: 'integer'),
        new OA\Property(property: 'last_page', type: 'integer'),
        new OA\Property(property: 'last_page_url', type: 'string'),
        new OA\Property(property: 'links', type: 'array', items: new OA\Items(ref: '#/components/schemas/ReviewedLinks')),
        new OA\Property(property: 'next_page_url', type: 'string', nullable: true),
        new OA\Property(property: 'path', type: 'string'),
        new OA\Property(property: 'per_page', type: 'integer'),
        new OA\Property(property: 'prev_page_url', type: 'string', nullable: true),
        new OA\Property(property: 'to', type: 'integer'),
        new OA\Property(property: 'total', type: 'number'),
    ],
    required: ['current_page', 'data', 'first_page_url', 'from', 'last_page', 'last_page_url', 'links', 'next_page_url', 'path', 'per_page', 'prev_page_url', 'to', 'total'],
)]
#[OA\Schema(
    schema: 'ReviewedAdminSpecificationsShow',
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
    schema: 'ReviewedAdminSpecificationsStore',
    type: 'object',
    properties: [
        new OA\Property(property: 'message', type: 'string'),
        new OA\Property(
            property: 'specification',
            type: 'object',
            properties: [
                new OA\Property(property: 'created_at', type: 'string'),
                new OA\Property(property: 'id', type: 'integer'),
                new OA\Property(property: 'name', type: 'string'),
                new OA\Property(property: 'store_id', type: 'integer'),
                new OA\Property(property: 'updated_at', type: 'string'),
            ],
        ),
    ],
)]
#[OA\Schema(
    schema: 'ReviewedAdminSpecificationsUpdate',
    type: 'object',
    properties: [
        new OA\Property(property: 'message', type: 'string'),
        new OA\Property(property: 'specification', ref: '#/components/schemas/ReviewedSpecification'),
    ],
)]
#[OA\Schema(
    schema: 'ReviewedAdminStaffWorkspaceInvoke',
    type: 'object',
    properties: [
        new OA\Property(
            property: 'branches',
            type: 'array',
            items: new OA\Items(
                type: 'object',
                properties: [
                    new OA\Property(property: 'id', type: 'integer'),
                    new OA\Property(property: 'name', type: 'string'),
                    new OA\Property(property: 'slug', type: 'string'),
                ],
            ),
        ),
        new OA\Property(property: 'permissions', type: 'array', items: new OA\Items(type: 'string')),
        new OA\Property(property: 'role', type: 'string'),
        new OA\Property(
            property: 'store',
            type: 'object',
            properties: [
                new OA\Property(property: 'id', type: 'integer'),
                new OA\Property(property: 'name', type: 'string'),
                new OA\Property(property: 'slug', type: 'string'),
            ],
        ),
        new OA\Property(property: 'user', ref: '#/components/schemas/ReviewedUser2'),
        new OA\Property(property: 'workspace', type: 'string'),
    ],
)]
#[OA\Schema(
    schema: 'ReviewedAdminStoreAssignStaff',
    type: 'object',
    properties: [
        new OA\Property(property: 'branch_id', type: 'integer'),
        new OA\Property(property: 'email', type: 'string'),
        new OA\Property(property: 'f_name', type: 'string'),
        new OA\Property(property: 'id', type: 'integer'),
        new OA\Property(property: 'l_name', type: 'string'),
        new OA\Property(property: 'permissions', type: 'array', items: new OA\Items(type: 'string')),
        new OA\Property(property: 'role', type: 'string'),
        new OA\Property(property: 'store_id', type: 'integer'),
    ],
)]
#[OA\Schema(
    schema: 'ReviewedAdminStoreBranches',
    type: 'array',
    items: new OA\Items(
        type: 'object',
        properties: [
            new OA\Property(property: 'id', type: 'integer'),
            new OA\Property(property: 'name', type: 'string'),
            new OA\Property(property: 'slug', type: 'string'),
        ],
    ),
)]
#[OA\Schema(
    schema: 'ReviewedAdminStoreCreateBranch',
    type: 'object',
    properties: [
        new OA\Property(property: 'created_at', type: 'string'),
        new OA\Property(property: 'id', type: 'integer'),
        new OA\Property(property: 'name', type: 'string'),
        new OA\Property(property: 'slug', type: 'string'),
        new OA\Property(property: 'store_id', type: 'integer'),
        new OA\Property(property: 'updated_at', type: 'string'),
    ],
)]
#[OA\Schema(
    schema: 'ReviewedAdminStoreCreateManager',
    type: 'object',
    properties: [
        new OA\Property(property: 'created_at', type: 'string'),
        new OA\Property(property: 'id', type: 'integer'),
        new OA\Property(property: 'manager', ref: '#/components/schemas/ReviewedUser2'),
        new OA\Property(property: 'manager_id', type: 'integer'),
        new OA\Property(property: 'name', type: 'string'),
        new OA\Property(property: 'slug', type: 'string'),
        new OA\Property(property: 'updated_at', type: 'string'),
    ],
)]
#[OA\Schema(
    schema: 'ReviewedAdminStoreCreateStaff',
    type: 'object',
    properties: [
        new OA\Property(property: 'branch_id', type: 'integer'),
        new OA\Property(property: 'email', type: 'string'),
        new OA\Property(property: 'f_name', type: 'string'),
        new OA\Property(property: 'id', type: 'integer'),
        new OA\Property(property: 'l_name', type: 'string'),
        new OA\Property(property: 'permissions', type: 'array', items: new OA\Items(type: 'string')),
        new OA\Property(property: 'role', type: 'string'),
        new OA\Property(property: 'store_id', type: 'integer'),
    ],
)]
#[OA\Schema(
    schema: 'ReviewedAdminStoreIndex',
    type: 'array',
    items: new OA\Items(
        type: 'object',
        properties: [
            new OA\Property(
                property: 'branches',
                type: 'array',
                items: new OA\Items(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'created_at', type: 'string'),
                        new OA\Property(property: 'id', type: 'integer'),
                        new OA\Property(property: 'name', type: 'string'),
                        new OA\Property(property: 'slug', type: 'string'),
                        new OA\Property(property: 'store_id', type: 'integer'),
                        new OA\Property(property: 'updated_at', type: 'string'),
                    ],
                ),
            ),
            new OA\Property(property: 'created_at', type: 'string'),
            new OA\Property(property: 'id', type: 'integer'),
            new OA\Property(
                property: 'manager',
                type: 'object',
                properties: [
                    new OA\Property(property: 'email', type: 'string'),
                    new OA\Property(property: 'f_name', type: 'string'),
                    new OA\Property(property: 'id', type: 'integer'),
                    new OA\Property(property: 'l_name', type: 'string'),
                ],
                nullable: true,
            ),
            new OA\Property(property: 'manager_id', type: 'integer', nullable: true),
            new OA\Property(property: 'name', type: 'string'),
            new OA\Property(property: 'slug', type: 'string'),
            new OA\Property(property: 'updated_at', type: 'string'),
        ],
    ),
)]
#[OA\Schema(
    schema: 'ReviewedAdminStoreManager',
    type: 'object',
    properties: [
        new OA\Property(property: 'created_at', type: 'string'),
        new OA\Property(property: 'id', type: 'integer'),
        new OA\Property(property: 'manager', ref: '#/components/schemas/ReviewedUser2'),
        new OA\Property(property: 'manager_id', type: 'integer'),
        new OA\Property(property: 'name', type: 'string'),
        new OA\Property(property: 'slug', type: 'string'),
        new OA\Property(property: 'updated_at', type: 'string'),
    ],
)]
#[OA\Schema(
    schema: 'ReviewedAdminStorePublicIndex',
    type: 'array',
    items: new OA\Items(
        type: 'object',
        properties: [
            new OA\Property(property: 'id', type: 'integer'),
            new OA\Property(property: 'name', type: 'string'),
            new OA\Property(property: 'slug', type: 'string'),
        ],
    ),
)]
#[OA\Schema(
    schema: 'ReviewedAdminStoreStaff',
    type: 'object',
    properties: [
        new OA\Property(property: 'available_permissions', type: 'array', items: new OA\Items(type: 'string')),
        new OA\Property(
            property: 'branch_roles',
            type: 'object',
            properties: [
                new OA\Property(property: 'branch_accountant', type: 'array', items: new OA\Items(type: 'string')),
                new OA\Property(property: 'branch_manager', type: 'array', items: new OA\Items(type: 'string')),
                new OA\Property(property: 'store_staff', type: 'array', items: new OA\Items(type: 'string')),
            ],
        ),
        new OA\Property(
            property: 'staff',
            type: 'array',
            items: new OA\Items(
                type: 'object',
                properties: [
                    new OA\Property(property: 'branch_id', type: 'integer'),
                    new OA\Property(property: 'email', type: 'string'),
                    new OA\Property(property: 'f_name', type: 'string'),
                    new OA\Property(property: 'id', type: 'integer'),
                    new OA\Property(property: 'l_name', type: 'string'),
                    new OA\Property(property: 'permissions', type: 'array', items: new OA\Items(type: 'string')),
                    new OA\Property(property: 'role', type: 'string'),
                    new OA\Property(property: 'store_id', type: 'integer'),
                ],
            ),
        ),
    ],
)]
#[OA\Schema(
    schema: 'ReviewedAdminStoreStore',
    type: 'object',
    properties: [
        new OA\Property(
            property: 'branches',
            type: 'array',
            items: new OA\Items(
                type: 'object',
                properties: [
                    new OA\Property(property: 'created_at', type: 'string'),
                    new OA\Property(property: 'id', type: 'integer'),
                    new OA\Property(property: 'name', type: 'string'),
                    new OA\Property(property: 'slug', type: 'string'),
                    new OA\Property(property: 'store_id', type: 'integer'),
                    new OA\Property(property: 'updated_at', type: 'string'),
                ],
            ),
        ),
        new OA\Property(property: 'created_at', type: 'string'),
        new OA\Property(property: 'id', type: 'integer'),
        new OA\Property(property: 'name', type: 'string'),
        new OA\Property(property: 'slug', type: 'string'),
        new OA\Property(property: 'updated_at', type: 'string'),
    ],
)]
#[OA\Schema(
    schema: 'ReviewedAdminStoreUpdate',
    type: 'object',
    properties: [
        new OA\Property(property: 'created_at', type: 'string'),
        new OA\Property(property: 'id', type: 'integer'),
        new OA\Property(property: 'manager_id', type: 'integer'),
        new OA\Property(property: 'name', type: 'string'),
        new OA\Property(property: 'slug', type: 'string'),
        new OA\Property(property: 'updated_at', type: 'string'),
    ],
)]
#[OA\Schema(
    schema: 'ReviewedAdminStoreUpdateBranch',
    type: 'object',
    properties: [
        new OA\Property(property: 'created_at', type: 'string'),
        new OA\Property(property: 'id', type: 'integer'),
        new OA\Property(property: 'name', type: 'string'),
        new OA\Property(property: 'slug', type: 'string'),
        new OA\Property(property: 'store_id', type: 'integer'),
        new OA\Property(property: 'updated_at', type: 'string'),
    ],
)]
#[OA\Schema(
    schema: 'ReviewedAdminUserIndex',
    type: 'object',
    properties: [
        new OA\Property(
            property: 'data',
            type: 'array',
            items: new OA\Items(
                type: 'object',
                properties: [
                    new OA\Property(property: 'created_at', type: 'string'),
                    new OA\Property(property: 'deleted_at', type: 'string', nullable: true),
                    new OA\Property(property: 'email', type: 'string'),
                    new OA\Property(property: 'f_name', type: 'string'),
                    new OA\Property(property: 'full name', type: 'string'),
                    new OA\Property(property: 'id', type: 'integer'),
                    new OA\Property(property: 'l_name', type: 'string'),
                    new OA\Property(property: 'phone', type: 'string', nullable: true),
                    new OA\Property(
                        property: 'roles',
                        type: 'array',
                        items: new OA\Items(
                            type: 'object',
                            properties: [
                                new OA\Property(property: 'name', type: 'string'),
                                new OA\Property(property: 'updated_at', type: 'string'),
                            ],
                        ),
                    ),
                    new OA\Property(property: 'updated_at', type: 'string'),
                ],
            ),
        ),
        new OA\Property(property: 'links', ref: '#/components/schemas/ReviewedLinks2'),
        new OA\Property(property: 'meta', ref: '#/components/schemas/ReviewedMeta'),
    ],
    required: ['data', 'links', 'meta'],
)]
#[OA\Schema(
    schema: 'ReviewedAdminUserShow',
    type: 'object',
    properties: [
        new OA\Property(
            property: 'data',
            type: 'object',
            properties: [
                new OA\Property(property: 'created_at', type: 'string'),
                new OA\Property(property: 'deleted_at', type: 'string', nullable: true),
                new OA\Property(property: 'email', type: 'string'),
                new OA\Property(property: 'f_name', type: 'string'),
                new OA\Property(property: 'full name', type: 'string'),
                new OA\Property(property: 'id', type: 'integer'),
                new OA\Property(property: 'l_name', type: 'string'),
                new OA\Property(property: 'phone', type: 'string', nullable: true),
                new OA\Property(
                    property: 'roles',
                    type: 'array',
                    items: new OA\Items(
                        type: 'object',
                        properties: [
                            new OA\Property(property: 'name', type: 'string'),
                            new OA\Property(property: 'updated_at', type: 'string'),
                        ],
                    ),
                ),
                new OA\Property(property: 'updated_at', type: 'string'),
            ],
        ),
    ],
)]
#[OA\Schema(
    schema: 'ReviewedAdminUserStore',
    type: 'object',
    properties: [
        new OA\Property(property: 'id', type: 'integer'),
        new OA\Property(property: 'massage', type: 'string'),
    ],
)]
#[OA\Schema(
    schema: 'ReviewedAdminUserUpdate',
    type: 'object',
    properties: [
        new OA\Property(property: 'message', type: 'string'),
        new OA\Property(property: 'user', ref: '#/components/schemas/ReviewedUser'),
    ],
)]
#[OA\Schema(
    schema: 'ReviewedAdminVariantSpecificationsIndex',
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
                    new OA\Property(property: 'deleted_at', type: 'string', nullable: true),
                    new OA\Property(property: 'id', type: 'integer'),
                    new OA\Property(property: 'product_variant_id', type: 'integer'),
                    new OA\Property(property: 'specification', ref: '#/components/schemas/ReviewedSpecification'),
                    new OA\Property(property: 'specification_id', type: 'integer'),
                    new OA\Property(property: 'store_id', type: 'integer'),
                    new OA\Property(property: 'updated_at', type: 'string'),
                    new OA\Property(property: 'value', type: 'string'),
                ],
            ),
        ),
        new OA\Property(property: 'first_page_url', type: 'string'),
        new OA\Property(property: 'from', type: 'integer'),
        new OA\Property(property: 'last_page', type: 'integer'),
        new OA\Property(property: 'last_page_url', type: 'string'),
        new OA\Property(property: 'links', type: 'array', items: new OA\Items(ref: '#/components/schemas/ReviewedLinks')),
        new OA\Property(property: 'next_page_url', type: 'string', nullable: true),
        new OA\Property(property: 'path', type: 'string'),
        new OA\Property(property: 'per_page', type: 'integer'),
        new OA\Property(property: 'prev_page_url', type: 'string', nullable: true),
        new OA\Property(property: 'to', type: 'integer'),
        new OA\Property(property: 'total', type: 'number'),
    ],
    required: ['current_page', 'data', 'first_page_url', 'from', 'last_page', 'last_page_url', 'links', 'next_page_url', 'path', 'per_page', 'prev_page_url', 'to', 'total'],
)]
#[OA\Schema(
    schema: 'ReviewedAdminVariantSpecificationsShow',
    type: 'object',
    properties: [
        new OA\Property(property: 'created_at', type: 'string'),
        new OA\Property(property: 'deleted_at', type: 'string', nullable: true),
        new OA\Property(property: 'id', type: 'integer'),
        new OA\Property(property: 'product_variant_id', type: 'integer'),
        new OA\Property(property: 'specification_id', type: 'integer'),
        new OA\Property(property: 'store_id', type: 'integer'),
        new OA\Property(property: 'updated_at', type: 'string'),
        new OA\Property(property: 'value', type: 'string'),
    ],
)]
#[OA\Schema(
    schema: 'ReviewedAdminVariantSpecificationsStore',
    type: 'object',
    properties: [
        new OA\Property(
            property: 'Variant Specifications',
            type: 'object',
            properties: [
                new OA\Property(property: 'created_at', type: 'string'),
                new OA\Property(property: 'id', type: 'integer'),
                new OA\Property(property: 'product_variant_id', type: 'integer'),
                new OA\Property(property: 'specification_id', type: 'integer'),
                new OA\Property(property: 'store_id', type: 'integer'),
                new OA\Property(property: 'updated_at', type: 'string'),
                new OA\Property(property: 'value', type: 'string'),
            ],
        ),
        new OA\Property(property: 'message', type: 'string'),
    ],
)]
#[OA\Schema(
    schema: 'ReviewedAdminVariantSpecificationsUpdate',
    type: 'object',
    properties: [
        new OA\Property(
            property: 'Variant Specifications',
            type: 'object',
            properties: [
                new OA\Property(property: 'created_at', type: 'string'),
                new OA\Property(property: 'deleted_at', type: 'string', nullable: true),
                new OA\Property(property: 'id', type: 'integer'),
                new OA\Property(property: 'product_variant_id', type: 'integer'),
                new OA\Property(property: 'specification_id', type: 'integer'),
                new OA\Property(property: 'store_id', type: 'integer'),
                new OA\Property(property: 'updated_at', type: 'string'),
                new OA\Property(property: 'value', type: 'string'),
            ],
        ),
        new OA\Property(property: 'message', type: 'string'),
    ],
)]
#[OA\Schema(
    schema: 'ReviewedAdminVisaSimulationSimulate',
    type: 'object',
    properties: [
        new OA\Property(property: 'reference', type: 'string'),
        new OA\Property(property: 'simulation', type: 'boolean'),
        new OA\Property(property: 'status', type: 'string'),
    ],
)]
final class ReviewedAdminResponses {}
