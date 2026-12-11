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
use JsonException;
use PHPUnit\Framework\AssertionFailedError;
use PHPUnit\Framework\Attributes\DataProvider;
use RecursiveArrayIterator;
use RecursiveIteratorIterator;
use ReflectionMethod;
use Tests\Support\ApiSurface;
use Tests\Support\ResponseEvidence;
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
            if ($auth) {
                $this->assertTrue(ApiSurface::requiresBearer($operation['security']), $key);
            } else {
                $this->assertTrue($operation['security'] === [] || in_array([], $operation['security'], true), $key);
            }
            foreach ($operation['security'] as $alternative) {
                foreach ($alternative as $scheme => $scopes) {
                    $this->assertArrayHasKey($scheme, $spec['components']['securitySchemes'], $key);
                    if ($scheme === 'Bearer') {
                        $this->assertSame([], $scopes, $key);
                    }
                }
            }
            $this->assertContains(ResolveStore::class, $routes[$key]['middleware'], $key);
        }
    }

    public function test_openapi_success_responses_declare_media_and_schemas_except_when_bodyless(): void
    {
        $spec = ApiSurface::read(storage_path('api-docs/api-docs.json'));
        foreach (ApiSurface::operations($spec) as $key => $operation) {
            $successes = array_filter($operation['responses'], fn ($status) => preg_match('/^2\d\d$/', (string) $status), ARRAY_FILTER_USE_KEY);
            $this->assertNotEmpty($successes, $key);
            foreach ($successes as $status => $response) {
                if ((int) $status === 204) {
                    $this->assertEmpty($response['content'] ?? [], $key);

                    continue;
                }
                $this->assertNotEmpty($response['content'] ?? [], "{$key} {$status}");
                foreach ($response['content'] as $media => $content) {
                    $this->assertNotEmpty($content['schema'] ?? [], "{$key} {$status} {$media}");
                }
            }
        }
    }

    public function test_bearer_cannot_be_optional_on_a_protected_route(): void
    {
        $this->assertFalse(ApiSurface::requiresBearer([['Bearer' => []], []]));
        $this->assertFalse(ApiSurface::requiresBearer([['Bearer' => []], ['AnotherScheme' => []]]));
        $this->assertTrue(ApiSurface::requiresBearer([['Bearer' => [], 'AnotherScheme' => []], ['Bearer' => []]]));
    }

    public function test_duplicate_parameters_are_rejected_but_operation_overrides_are_legal(): void
    {
        $header = ['in' => 'header', 'name' => 'X-Store', 'schema' => ['type' => 'string']];
        $override = array_replace($header, ['name' => 'x-store', 'required' => true]);
        $spec = ['paths' => ['/api/example' => ['parameters' => [$header], 'get' => ['parameters' => [$override]]]]];
        $this->assertSame(['header:x-store' => $override], ApiSurface::operations($spec)['GET /api/example']['parameters']);
        $spec['paths']['/api/example']['get']['parameters'][] = $header;
        $this->expectException(JsonException::class);
        $this->expectExceptionMessage('Duplicate OpenAPI parameter header:x-store');
        ApiSurface::operations($spec);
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

    public function test_reviewed_payload_validation_rejects_missing_fields_and_wrong_json_types(): void
    {
        $spec = ApiSurface::read(storage_path('api-docs/api-docs.json'));
        $schema = ['$ref' => '#/components/schemas/ReviewedMessage'];
        $this->assertSame([], ResponseEvidence::schemaErrors((object) ['message' => 'Test'], $schema, $spec));
        $this->assertSame(['$ expected object'], ResponseEvidence::schemaErrors([], $schema, $spec));
        $this->assertSame(['$.message is required'], ResponseEvidence::schemaErrors((object) [], $schema, $spec));
        $this->assertSame(['$.message expected string'], ResponseEvidence::schemaErrors((object) ['message' => 42], $schema, $spec));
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
            if (in_array('required', $rules, true) && ! in_array('sometimes', $rules, true)) {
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
            $this->assertSame(ApiSurface::security($old['security']), ApiSurface::security($new['security']), $key);
            $this->assertSchemaCompatible($old['requestBody'] ?? [], $new['requestBody'] ?? [], $key.' request', true);
            $this->assertSchemaCompatible($old['parameters'], $new['parameters'], $key.' parameters', true);
            $this->assertRequestReferencesCompatible([...$old['parameters'], $old['requestBody'] ?? []],
                $before['schemas'], $after['schemas'], $key);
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
        $this->assertSchemaCompatible(['schema' => [
            'type' => 'string', 'minLength' => 4, 'maxLength' => 8,
            'enum' => ['first', 'second'], 'pattern' => '^[a-z]+$',
        ]], ['schema' => [
            'type' => 'string', 'minLength' => 2, 'maxLength' => 12,
            'enum' => ['second', 'first', 'third'],
        ]], 'request widening', true);
        $this->assertSchemaCompatible(['schema' => ['type' => 'integer']], [
            'schema' => ['type' => 'number'],
        ], 'numeric widening', true);
    }

    public static function narrowedRequests(): array
    {
        return [
            'added length limit' => [['type' => 'string'], ['type' => 'string', 'minLength' => 2]],
            'raised numeric minimum' => [['minimum' => 1], ['minimum' => 2]],
            'added exclusive boundary' => [['minimum' => 1], ['minimum' => 1, 'exclusiveMinimum' => true]],
            'added pattern' => [['type' => 'string'], ['type' => 'string', 'pattern' => '^[a-z]+$']],
            'added format' => [['type' => 'string'], ['type' => 'string', 'format' => 'date']],
            'reduced enum' => [['enum' => ['first', 'second']], ['enum' => ['first']]],
            'removed null' => [['type' => 'string', 'nullable' => true], ['type' => 'string']],
            'closed object' => [['type' => 'object'], ['type' => 'object', 'additionalProperties' => false]],
            'added required property' => [['type' => 'object'], ['type' => 'object', 'required' => ['id']]],
            'restricted array' => [['type' => 'array', 'items' => ['type' => 'string']], [
                'type' => 'array', 'items' => ['type' => 'string', 'maxLength' => 2],
            ]],
        ];
    }

    #[DataProvider('narrowedRequests')]
    public function test_request_constraints_cannot_be_narrowed_silently(array $before, array $after): void
    {
        $this->expectException(AssertionFailedError::class);
        $this->assertSchemaCompatible(['schema' => $before], ['schema' => $after], 'request', true);
    }

    public function test_request_component_is_checked_with_request_compatibility_rules(): void
    {
        $this->expectException(AssertionFailedError::class);
        $this->assertRequestReferencesCompatible(
            ['schema' => ['$ref' => '#/components/schemas/Input']],
            ['Input' => ['type' => 'object', 'properties' => ['text' => ['type' => 'string']]]],
            ['Input' => ['type' => 'object', 'properties' => ['text' => ['type' => 'string', 'maxLength' => 2]]]],
            'request',
        );
    }

    private function assertRequestReferencesCompatible(array $request, array $before, array $after, string $path): void
    {
        $pending = [$request];
        $visited = [];
        while ($pending !== []) {
            $node = array_pop($pending);
            foreach (new RecursiveIteratorIterator(new RecursiveArrayIterator($node)) as $key => $value) {
                if ($key !== '$ref' || ! str_starts_with($value, '#/components/schemas/') || isset($visited[$value])) {
                    continue;
                }
                $visited[$value] = true;
                $oldSchema = ApiSurface::reference(['components' => ['schemas' => $before]], $value);
                $newSchema = ApiSurface::reference(['components' => ['schemas' => $after]], $value);
                $this->assertSchemaCompatible($oldSchema, $newSchema, $path.' '.$value, true, 'schema');
                $pending[] = $oldSchema;
            }
        }
    }

    private function assertSchemaCompatible(array $before, array $after, string $path, bool $request = false, string $context = ''): void
    {
        $constraints = [];
        if ($request && $context === 'schema') {
            $constraints = $this->assertRequestConstraints($before, $after, $path);
        }
        if ($request && $context !== 'properties') {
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
            if (in_array($key, $constraints, true)) {
                continue;
            }
            if ($request && $key === 'required' && $context !== 'properties') {
                if (is_array($value)) {
                    $this->assertEmpty(array_diff($after[$key] ?? [], $value), $field);
                } elseif ($value === false) {
                    $this->assertFalse($after[$key] ?? false, $field);
                }

                continue;
            }
            $this->assertArrayHasKey($key, $after, $field);
            if ($key === 'required' && is_array($value) && $context !== 'properties') {
                $this->assertEmpty(array_diff($value, $after[$key]), $field);
            } elseif (is_array($value) && ($value === [] || ! array_is_list($value))) {
                $this->assertIsArray($after[$key], $field);
                $child = match (true) {
                    $context === 'properties', in_array($key, ['schema', 'items', 'additionalProperties'], true) => 'schema',
                    $key === 'properties' => 'properties',
                    default => '',
                };
                $this->assertSchemaCompatible($value, $after[$key], $field, $request, $child);
            } else {
                $this->assertSame($value, $after[$key], $field);
            }
        }
    }

    private function assertRequestConstraints(array $before, array $after, string $path): array
    {
        $checked = [];
        foreach (['minLength' => 0, 'minItems' => 0, 'minProperties' => 0, 'minimum' => -INF] as $key => $default) {
            $this->assertLessThanOrEqual($before[$key] ?? $default, $after[$key] ?? $default, "{$path}.{$key}");
            $checked[] = $key;
        }
        foreach (['maxLength', 'maxItems', 'maxProperties', 'maximum'] as $key) {
            $this->assertGreaterThanOrEqual($before[$key] ?? INF, $after[$key] ?? INF, "{$path}.{$key}");
            $checked[] = $key;
        }
        foreach (['exclusiveMinimum' => 'minimum', 'exclusiveMaximum' => 'maximum'] as $exclusive => $bound) {
            if (($after[$exclusive] ?? false) && ! ($before[$exclusive] ?? false)) {
                $this->assertNotSame($before[$bound] ?? null, $after[$bound] ?? null, "{$path}.{$exclusive}");
            }
            $checked[] = $exclusive;
        }
        foreach (['pattern', 'format', 'multipleOf', 'not', 'allOf', 'oneOf', 'anyOf'] as $key) {
            if (isset($after[$key])) {
                $this->assertSame($before[$key] ?? null, $after[$key], "{$path}.{$key}");
            }
            $checked[] = $key;
        }
        foreach (['uniqueItems' => [false, true], 'nullable' => [false, false]] as $key => [$default, $narrowed]) {
            if (($after[$key] ?? $default) === $narrowed) {
                $this->assertSame($narrowed, $before[$key] ?? $default, "{$path}.{$key}");
            }
            $checked[] = $key;
        }
        if (isset($after['type'])) {
            $prior = $before['type'] ?? null;
            $this->assertTrue($prior === $after['type'] || ($prior === 'integer' && $after['type'] === 'number'), "{$path}.type");
        }
        if (isset($after['enum'])) {
            $this->assertIsArray($before['enum'] ?? null, "{$path}.enum");
            foreach ($before['enum'] as $value) {
                $this->assertTrue(in_array($value, $after['enum'], true), "{$path}.enum");
            }
        }
        if (isset($after['additionalProperties']) && $after['additionalProperties'] !== true) {
            $this->assertSame($before['additionalProperties'] ?? true, $after['additionalProperties'], "{$path}.additionalProperties");
        }
        $this->assertSame($before['default'] ?? null, $after['default'] ?? null, "{$path}.default");

        return [...$checked, 'type', 'enum', 'additionalProperties', 'default'];
    }
}
