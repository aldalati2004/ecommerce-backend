<?php

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Tests\Support\TestDatabase;

require __DIR__.'/../../vendor/autoload.php';

$input = json_decode(stream_get_contents(STDIN), true, flags: JSON_THROW_ON_ERROR);
$app = require __DIR__.'/../../bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();
TestDatabase::configure($app);
if (DB::connection()->getDriverName() !== 'pgsql') {
    throw new RuntimeException('The independent HTTP worker requires the protected PostgreSQL test connection.');
}
config(['cache.default' => 'array', 'session.driver' => 'array', 'mail.default' => 'array', 'broadcasting.default' => 'null']);
DB::selectOne("select set_config('application_name', ?, false)", [$input['name']]);
DB::statement("set lock_timeout = '28s'");
DB::statement("set statement_timeout = '32s'");

$request = Request::create($input['uri'], $input['method'], server: [
    'HTTP_ACCEPT' => 'application/json',
    'CONTENT_TYPE' => 'application/json',
    ...(! empty($input['token']) ? ['HTTP_AUTHORIZATION' => 'Bearer '.$input['token']] : []),
    ...($input['headers'] ?? []),
], content: json_encode($input['payload'], JSON_THROW_ON_ERROR));
$response = $kernel->handle($request);
$kernel->terminate($request, $response);
echo json_encode([
    'status' => $response->getStatusCode(),
    'json' => json_decode($response->getContent(), true),
], JSON_THROW_ON_ERROR);
