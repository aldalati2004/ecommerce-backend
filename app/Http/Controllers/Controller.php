<?php

namespace App\Http\Controllers;

use OpenApi\Attributes as OA;

#[OA\Info(
    version: '1.0.0',
    title: 'Ecommerce API',
    description: 'API routes accept X-Locale (en or ar), X-Store and X-Branch (slugs), and X-Currency where converted prices are supported. Omitted scope selectors use the assigned store and branch when present, otherwise the default store and main branch. Invalid or unauthorized scope selections may be rejected before the action runs.',
)]
#[OA\SecurityScheme(
    securityScheme: 'Bearer',
    type: 'http',
    description: 'Paste the Sanctum token returned by POST /api/login into Authorize.',
    scheme: 'Bearer'
)]
abstract class Controller
{
    //
}
