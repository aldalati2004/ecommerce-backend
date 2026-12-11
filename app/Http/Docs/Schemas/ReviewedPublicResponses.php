<?php

namespace App\Http\Docs\Schemas;

use OpenApi\Attributes as OA;

// Success response schemas verified against Laravel HTTP fixtures on SQLite and PostgreSQL.
#[OA\Schema(
    schema: 'ReviewedPublicBestsellerBestseller',
    type: 'object',
    properties: [
        new OA\Property(
            property: 'best seller',
            type: 'object',
            properties: [
                new OA\Property(property: 'current_page', type: 'integer'),
                new OA\Property(
                    property: 'data',
                    type: 'array',
                    items: new OA\Items(
                        type: 'object',
                        properties: [
                            new OA\Property(property: 'product_variant_id', type: 'integer'),
                            new OA\Property(property: 'total_quantity', type: 'integer'),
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
        ),
    ],
)]
#[OA\Schema(
    schema: 'ReviewedPublicBrandIndex',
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
    schema: 'ReviewedPublicBrandShow',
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
    schema: 'ReviewedPublicCategoryIndex',
    type: 'object',
    properties: [
        new OA\Property(property: 'current_page', type: 'integer'),
        new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/ReviewedCategory')),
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
    schema: 'ReviewedPublicCategoryShow',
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
    schema: 'ReviewedPublicProductImagesIndex',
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
                    new OA\Property(property: 'is_primary', anyOf: [new OA\Schema(type: 'boolean'), new OA\Schema(type: 'integer')]),
                    new OA\Property(property: 'path', type: 'string'),
                    new OA\Property(property: 'product', ref: '#/components/schemas/ReviewedProduct'),
                    new OA\Property(property: 'product_id', type: 'integer'),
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
    schema: 'ReviewedPublicProductImagesShow',
    type: 'array',
    items: new OA\Items(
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
    ),
)]
#[OA\Schema(
    schema: 'ReviewedPublicProductImagesShowProductImage',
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
)]
#[OA\Schema(
    schema: 'ReviewedPublicProductIndex',
    type: 'object',
    properties: [
        new OA\Property(property: 'current_page', type: 'integer'),
        new OA\Property(
            property: 'data',
            type: 'array',
            items: new OA\Items(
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
    schema: 'ReviewedPublicProductShow',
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
    schema: 'ReviewedPublicProductVariantsIndex',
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
                            new OA\Property(property: 'usd', type: 'integer'),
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
                            new OA\Property(property: 'image_urls', type: 'array', items: new OA\Items(type: 'string')),
                            new OA\Property(property: 'is_active', anyOf: [new OA\Schema(type: 'boolean'), new OA\Schema(type: 'integer')]),
                            new OA\Property(property: 'name', type: 'string'),
                            new OA\Property(property: 'variant_count', type: 'integer'),
                        ],
                    ),
                    new OA\Property(property: 'quantity', type: 'integer'),
                    new OA\Property(property: 'sku', type: 'string'),
                    new OA\Property(
                        property: 'specifications',
                        type: 'array',
                        items: new OA\Items(
                            type: 'object',
                            properties: [
                                new OA\Property(property: 'name', type: 'string'),
                                new OA\Property(property: 'value', type: 'string'),
                            ],
                        ),
                    ),
                ],
            ),
        ),
        new OA\Property(property: 'links', ref: '#/components/schemas/ReviewedLinks2'),
        new OA\Property(
            property: 'meta',
            type: 'object',
            properties: [
                new OA\Property(property: 'current_page', type: 'integer'),
                new OA\Property(property: 'from', type: 'integer', nullable: true),
                new OA\Property(property: 'last_page', type: 'integer'),
                new OA\Property(property: 'links', type: 'array', items: new OA\Items(ref: '#/components/schemas/ReviewedLinks')),
                new OA\Property(property: 'path', type: 'string'),
                new OA\Property(property: 'per_page', type: 'integer'),
                new OA\Property(property: 'to', type: 'integer', nullable: true),
                new OA\Property(property: 'total', type: 'number'),
            ],
        ),
    ],
    required: ['data', 'links', 'meta'],
)]
#[OA\Schema(
    schema: 'ReviewedPublicProductVariantsIndexByProduct',
    type: 'object',
    properties: [
        new OA\Property(property: 'created_at', type: 'string'),
        new OA\Property(property: 'deleted_at', type: 'string', nullable: true),
        new OA\Property(property: 'id', type: 'integer'),
        new OA\Property(property: 'price', anyOf: [new OA\Schema(type: 'number'), new OA\Schema(type: 'string')]),
        new OA\Property(property: 'product_id', type: 'integer'),
        new OA\Property(property: 'sku', type: 'string'),
        new OA\Property(property: 'store_id', type: 'integer'),
        new OA\Property(property: 'updated_at', type: 'string'),
    ],
)]
#[OA\Schema(
    schema: 'ReviewedPublicProductVariantsViewoneversionproduct',
    type: 'object',
    properties: [
        new OA\Property(
            property: 'data',
            type: 'object',
            properties: [
                new OA\Property(property: 'available_quantity', type: 'integer'),
                new OA\Property(property: 'currency', type: 'string'),
                new OA\Property(property: 'id', type: 'integer'),
                new OA\Property(property: 'in_stock', type: 'boolean'),
                new OA\Property(property: 'price', anyOf: [new OA\Schema(type: 'number'), new OA\Schema(type: 'string')]),
                new OA\Property(
                    property: 'price_money',
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'local', ref: '#/components/schemas/ReviewedLocal'),
                        new OA\Property(property: 'usd', type: 'integer'),
                    ],
                ),
                new OA\Property(property: 'quantity', type: 'integer'),
                new OA\Property(property: 'sku', type: 'string'),
            ],
        ),
    ],
)]
#[OA\Schema(
    schema: 'ReviewedPublicShippingMethodsIndex',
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
    schema: 'ReviewedPublicShippingMethodsShow',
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
    schema: 'ReviewedPublicSpecificationsIndex',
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
    schema: 'ReviewedPublicSpecificationsShow',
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
    schema: 'ReviewedPublicVariantSpecificationsIndex',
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
                    new OA\Property(
                        property: 'product_variant',
                        type: 'object',
                        properties: [
                            new OA\Property(property: 'created_at', type: 'string'),
                            new OA\Property(property: 'deleted_at', type: 'string', nullable: true),
                            new OA\Property(property: 'id', type: 'integer'),
                            new OA\Property(property: 'price', anyOf: [new OA\Schema(type: 'number'), new OA\Schema(type: 'string')]),
                            new OA\Property(property: 'product_id', type: 'integer'),
                            new OA\Property(property: 'sku', type: 'string'),
                            new OA\Property(property: 'store_id', type: 'integer'),
                            new OA\Property(property: 'updated_at', type: 'string'),
                        ],
                    ),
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
    schema: 'ReviewedPublicVariantSpecificationsShow',
    type: 'object',
    properties: [
        new OA\Property(property: 'created_at', type: 'string'),
        new OA\Property(property: 'deleted_at', type: 'string', nullable: true),
        new OA\Property(property: 'id', type: 'integer'),
        new OA\Property(
            property: 'product_variant',
            type: 'object',
            properties: [
                new OA\Property(property: 'created_at', type: 'string'),
                new OA\Property(property: 'deleted_at', type: 'string', nullable: true),
                new OA\Property(property: 'id', type: 'integer'),
                new OA\Property(property: 'price', anyOf: [new OA\Schema(type: 'number'), new OA\Schema(type: 'string')]),
                new OA\Property(property: 'product_id', type: 'integer'),
                new OA\Property(property: 'sku', type: 'string'),
                new OA\Property(property: 'store_id', type: 'integer'),
                new OA\Property(property: 'updated_at', type: 'string'),
            ],
        ),
        new OA\Property(property: 'product_variant_id', type: 'integer'),
        new OA\Property(property: 'specification', ref: '#/components/schemas/ReviewedSpecification'),
        new OA\Property(property: 'specification_id', type: 'integer'),
        new OA\Property(property: 'store_id', type: 'integer'),
        new OA\Property(property: 'updated_at', type: 'string'),
        new OA\Property(property: 'value', type: 'string'),
    ],
)]
final class ReviewedPublicResponses {}
