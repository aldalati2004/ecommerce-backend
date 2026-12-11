<?php

namespace App\Http\Docs;

use Attribute;
use OpenApi\Attributes as OA;

#[OA\Parameter(
    name: 'x-locale',
    in: 'header',
    required: false,
    description: 'Response language.',
    schema: new OA\Schema(type: 'string', enum: ['en', 'ar']),
    example: 'en'
)]
#[OA\Parameter(
    name: 'X-Currency',
    in: 'header',
    required: false,
    description: 'Currency code used to convert prices (e.g. USD, EUR, SYP). Falls back to USD when missing or inactive.',
    schema: new OA\Schema(type: 'string'),
    example: 'EUR'
)]
#[OA\Parameter(
    parameter: 'store',
    name: 'X-Store',
    in: 'header',
    description: 'Store slug. Defaults to the account store or the platform default.',
    schema: new OA\Schema(type: 'string'),
    example: 'default'
)]
#[OA\Parameter(
    parameter: 'branch',
    name: 'X-Branch',
    in: 'header',
    description: 'Branch slug in the selected store. Defaults to the account branch or the main branch.',
    schema: new OA\Schema(type: 'string'),
    example: 'main'
)]
#[OA\Parameter(
    name: 'authorization',
    in: 'header',
    required: false,
    description: 'Sanctum token. Paste the raw token (e.g. 1|xxxx) or Bearer {token} — both work. Or use the Authorize button.',
    schema: new OA\Schema(type: 'string'),
    example: '1|xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx'
)]
#[OA\Parameter(
    name: 'page',
    in: 'query',
    required: false,
    schema: new OA\Schema(type: 'integer'),
    example: 1
)]
#[OA\Parameter(
    name: 'limit',
    in: 'query',
    required: false,
    schema: new OA\Schema(type: 'integer', enum: [10, 20, 25, 30, 50]),
    example: 10
)]
#[Attribute(Attribute::TARGET_CLASS)]
class Parameters
{
    public function __construct() {}
}
