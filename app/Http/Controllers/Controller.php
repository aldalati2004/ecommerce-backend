<?php

namespace App\Http\Controllers;

use OpenApi\Attributes as OA;

#[OA\Info(
    version: '1.0.0',
    title: 'Ecommerce API'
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
