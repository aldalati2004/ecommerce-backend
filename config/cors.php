<?php

$local = in_array(env('APP_ENV', 'production'), ['local', 'testing'], true);
$origins = array_map('trim', explode(',', (string) env('CORS_ALLOWED_ORIGINS', '')));

return [
    'paths' => ['api/*', 'sanctum/csrf-cookie'],
    'allowed_methods' => ['*'],
    'allowed_origins' => $local ? ['*'] : array_values(array_filter($origins, fn (string $origin) => filter_var($origin, FILTER_VALIDATE_URL) !== false
        && parse_url($origin, PHP_URL_SCHEME) === 'https'
        && ! str_contains($origin, '*')
        && parse_url($origin, PHP_URL_PATH) === null
        && parse_url($origin, PHP_URL_QUERY) === null
        && parse_url($origin, PHP_URL_FRAGMENT) === null
        && parse_url($origin, PHP_URL_USER) === null
    )),
    'allowed_origins_patterns' => [],
    'allowed_headers' => ['*'],
    'exposed_headers' => [],
    'max_age' => 0,
    'supports_credentials' => false,
];
