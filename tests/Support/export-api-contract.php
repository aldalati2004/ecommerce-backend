<?php

use Illuminate\Contracts\Console\Kernel;
use Tests\Support\ApiSurface;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$snapshot = ApiSurface::snapshot($app['router'], ApiSurface::read(storage_path('api-docs/api-docs.json')));
echo json_encode($snapshot, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), PHP_EOL;
