<?php

namespace Tests\Feature;

use App\Http\Middleware\ResolveStore;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\SaleOrder\StoreSaleOrder;
use App\Http\Requests\User\UpdateUserRequest;
use App\Models\User;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Foundation\Http\FormRequest;
use RecursiveArrayIterator;
use RecursiveIteratorIterator;
use ReflectionMethod;
use Tests\Support\ApiSurface;
use Tests\TestCase;

class ApiContractTest extends TestCase
{
    public function test_openapi_covers_supported_application_routes_with_valid_parameters_and_authorization(): void
    {
        $spec = ApiSurface::read(storage_path('api-docs/api-docs.json'));
        $this->assertMatchesRegularExpression('/^3\.0\.\d+$/', $spec['openapi']);
        $this->assertNotEmpty($spec['info']['title']);
        $this->assertNotEmpty($spec['info']['version']);
        $this->assertSame('bearer', strtolower($spec['components']['securitySchemes']['Bearer']['scheme']));
        $routes = ApiSurface::routes($this->app['router']);
        foreach (ApiSurface::LEGACY_OPERATIONS as $legacy) {
            $this->assertArrayHasKey($legacy, $routes);
            unset($routes[$legacy]);
        }
        $operations = ApiSurface::operations($spec);
        $this->assertSame(array_keys($routes), array_keys($operations), 'OpenAPI and the registered application routes differ.');

        $ids = [];
        foreach ($operations as $key => $operation) {
            $id = $operation['operationId'] ?? '';
            $this->assertNotEmpty($id, $key);
            $this->assertArrayNotHasKey($id, $ids, $key);
            $ids[$id] = true;
            $this->assertNotEmpty($operation['tags'], $key);
            $this->assertNotEmpty($operation['responses'], $key);
            preg_match_all('/\{([^}]+)\}/', $key, $path);
            $pathParameters = array_filter($operation['parameters'], fn (array $parameter) => $parameter['in'] === 'path');
            $this->assertEqualsCanonicalizing($path[1], array_column($pathParameters, 'name'), $key);
            foreach ($pathParameters as $parameter) {
                $this->assertTrue($parameter['required'] ?? false, $key);
                $this->assertArrayHasKey('schema', $parameter, $key);
            }
            $auth = in_array(Authenticate::class.':sanctum', $routes[$key]['middleware'], true);
            $this->assertSame($auth, in_array(['Bearer' => []], $operation['security'], true), $key);
            $this->assertContains(ResolveStore::class, $routes[$key]['middleware'], $key);
        }
    }

    public function test_openapi_references_resolve(): void
    {
        $spec = ApiSurface::read(storage_path('api-docs/api-docs.json'));
        foreach (new RecursiveIteratorIterator(new RecursiveArrayIterator($spec)) as $key => $value) {
            if ($key === '$ref') {
                $this->assertNotEmpty(ApiSurface::reference($spec, $value), $value);
            }
        }
    }

    public function test_registered_application_controller_actions_are_public_and_exist(): void
    {
        foreach ($this->app['router']->getRoutes() as $route) {
            $class = $route->getControllerClass();
            if ($class === null || ! str_starts_with($class, 'App\\Http\\Controllers\\')) {
                continue;
            }
            $method = str_contains($route->getActionName(), '@') ? $route->getActionMethod() : '__invoke';
            $this->assertTrue(method_exists($class, $method), $route->getActionName());
            $this->assertTrue((new ReflectionMethod($class, $method))->isPublic(), $route->getActionName());
        }
    }

    public function test_core_form_requests_match_documented_required_fields(): void
    {
        $operations = ApiSurface::operations(ApiSurface::read(storage_path('api-docs/api-docs.json')));
        config(['services.vonage.verify_customer_phone' => false]);
        foreach ([
            'POST /api/login' => new LoginRequest,
            'POST /api/reg' => new RegisterRequest,
            'POST /api/saleOrder' => new StoreSaleOrder,
            'POST /api/sham-cash/checkout' => new StoreSaleOrder,
            'PUT /api/userme' => new UpdateUserRequest,
        ] as $key => $request) {
            $request->setUserResolver(static fn () => (new User)->forceFill(['id' => 1]));
            $documented = $operations[$key]['requestBody']['content']['application/json']['schema']['required'] ?? [];
            $this->assertEqualsCanonicalizing($this->requiredFields($request), $documented, $key);
        }
    }

    private function requiredFields(FormRequest $request): array
    {
        $fields = [];
        foreach ($request->rules() as $name => $rules) {
            $rules = is_string($rules) ? explode('|', $rules) : $rules;
            if (in_array('required', $rules, true)) {
                $fields[] = $name;
                if (in_array('confirmed', $rules, true)) {
                    $fields[] = $name.'_confirmation';
                }
            }
        }

        return $fields;
    }

    public function test_supported_api_stays_compatible_with_the_reviewed_contract(): void
    {
        $before = ApiSurface::read(base_path('docs/api/contracts/baseline.json'));
        $spec = ApiSurface::read(storage_path('api-docs/api-docs.json'));
        $after = ApiSurface::snapshot($this->app['router'], $spec);

        foreach ($before['operations'] as $key => $contract) {
            $this->assertArrayHasKey($key, $after['operations']);
            $current = $after['operations'][$key];
            foreach (['controller', 'middleware', 'constraints'] as $field) {
                $this->assertSame($contract[$field], $current[$field], $key.' '.$field);
            }
            if ($contract['route_name'] !== null) {
                $this->assertSame($contract['route_name'], $current['route_name'], $key.' route name');
            }
            if (! isset($contract['openapi'])) {
                continue;
            }

            $old = $contract['openapi'];
            $new = $current['openapi'];
            $this->assertSame($old['operationId'], $new['operationId'], $key);
            $this->assertSame($old['security'], $new['security'], $key);
            $this->assertSchemaCompatible($old['requestBody'] ?? [], $new['requestBody'] ?? [], $key.' request', true);
            $this->assertSchemaCompatible($old['parameters'], $new['parameters'], $key.' parameters', true);
            $this->assertSchemaCompatible($old['responses'], $new['responses'], $key.' response');
        }
        $this->assertSchemaCompatible($before['schemas'], $after['schemas'], 'components.schemas');
    }

    public function test_adding_an_optional_request_field_or_enriching_an_existing_response_is_compatible(): void
    {
        $this->assertSchemaCompatible(
            ['type' => 'object', 'properties' => ['id' => ['type' => 'integer']]],
            ['type' => 'object', 'properties' => ['id' => ['type' => 'integer'], 'note' => ['type' => 'string']]],
            'request',
            true,
        );
        $this->assertSchemaCompatible(
            ['200' => []],
            ['200' => ['content' => ['application/json' => ['schema' => ['type' => 'object']]]]],
            'responses',
        );
    }

    private function assertSchemaCompatible(array $before, array $after, string $path, bool $request = false): void
    {
        if ($request) {
            foreach (array_diff_key($after, $before) as $addition) {
                if (is_array($addition) && array_key_exists('in', $addition)) {
                    $this->assertFalse($addition['required'] ?? false, $path.' introduced a required parameter');
                }
            }
            if (! isset($before['required'])) {
                $this->assertEmpty($after['required'] ?? [], $path.' introduced a requirement');
            }
        }
        foreach ($before as $key => $value) {
            $field = $path.'.'.$key;
            if ($request && $key === 'required') {
                if (is_array($value)) {
                    $this->assertEmpty(array_diff($after[$key] ?? [], $value), $field);
                } elseif ($value === false) {
                    $this->assertFalse($after[$key] ?? false, $field);
                }

                continue;
            }
            $this->assertArrayHasKey($key, $after, $field);
            if ($key === 'required' && is_array($value)) {
                $this->assertEmpty(array_diff($value, $after[$key]), $field);
            } elseif ($key === 'enum' && $request) {
                $this->assertEmpty(array_diff($value, $after[$key]), $field);
            } elseif (is_array($value) && ($value === [] || ! array_is_list($value))) {
                $this->assertIsArray($after[$key], $field);
                $this->assertSchemaCompatible($value, $after[$key], $field, $request);
            } else {
                $this->assertSame($value, $after[$key], $field);
            }
        }
    }
}
