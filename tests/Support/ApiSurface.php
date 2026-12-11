<?php

namespace Tests\Support;

use Illuminate\Routing\Router;
use JsonException;

final class ApiSurface
{
    public const LEGACY_OPERATIONS = ['GET /api/user'];

    private const METHODS = ['get', 'post', 'put', 'patch', 'delete', 'options', 'head', 'trace'];

    public static function routes(Router $router): array
    {
        $routes = [];
        foreach ($router->getRoutes() as $route) {
            $uri = '/'.$route->uri();
            if (! str_starts_with($uri, '/api/') || str_starts_with($route->getName() ?? '', 'l5-swagger.')) {
                continue;
            }

            foreach ($route->methods() as $method) {
                if ($method === 'HEAD' && in_array('GET', $route->methods(), true)) {
                    continue;
                }
                $routes[$method.' '.$uri] = [
                    'route_name' => $route->getName(),
                    'controller' => $route->getActionName(),
                    'middleware' => array_values($router->gatherRouteMiddleware($route)),
                    'constraints' => $route->wheres,
                ];
            }
        }
        ksort($routes);

        return $routes;
    }

    public static function operations(array $spec): array
    {
        $operations = [];
        foreach ($spec['paths'] as $path => $item) {
            foreach ($item as $method => $operation) {
                if (! in_array($method, self::METHODS, true)) {
                    continue;
                }
                $operations[strtoupper($method).' '.$path] = [
                    ...$operation,
                    'parameters' => array_replace(
                        self::parameters($spec, $item['parameters'] ?? [], $path),
                        self::parameters($spec, $operation['parameters'] ?? [], strtoupper($method).' '.$path),
                    ),
                    'security' => $operation['security'] ?? $spec['security'] ?? [],
                ];
            }
        }
        ksort($operations);

        return $operations;
    }

    private static function parameters(array $spec, array $entries, string $location): array
    {
        $parameters = [];
        foreach ($entries as $parameter) {
            if (isset($parameter['$ref'])) {
                $parameter = self::reference($spec, $parameter['$ref']);
            }
            $name = $parameter['in'] === 'header' ? strtolower($parameter['name']) : $parameter['name'];
            $key = $parameter['in'].':'.$name;
            if (array_key_exists($key, $parameters)) {
                throw new JsonException("Duplicate OpenAPI parameter {$key} at {$location}");
            }
            $parameters[$key] = $parameter;
        }

        return $parameters;
    }

    public static function security(array $alternatives): array
    {
        foreach ($alternatives as &$requirements) {
            ksort($requirements);
            foreach ($requirements as &$scopes) {
                sort($scopes);
            }
        }
        unset($requirements, $scopes);
        usort($alternatives, fn ($a, $b) => json_encode($a) <=> json_encode($b));

        return $alternatives;
    }

    public static function requiresBearer(array $alternatives): bool
    {
        return $alternatives !== []
            && array_all($alternatives, fn (array $requirements) => array_key_exists('Bearer', $requirements));
    }

    public static function reference(array $spec, string $reference): array
    {
        if (! str_starts_with($reference, '#/')) {
            throw new JsonException('Expected a local OpenAPI reference: '.$reference);
        }
        $value = $spec;
        foreach (explode('/', substr($reference, 2)) as $part) {
            $key = str_replace(['~1', '~0'], ['/', '~'], $part);
            if (! is_array($value) || ! array_key_exists($key, $value)) {
                throw new JsonException('Unresolved OpenAPI reference: '.$reference);
            }
            $value = $value[$key];
        }

        return $value;
    }

    public static function snapshot(Router $router, array $spec): array
    {
        $routes = self::routes($router);
        foreach (self::operations($spec) as $key => $operation) {
            $routes[$key]['openapi'] = self::contractData(array_intersect_key($operation, array_flip([
                'operationId', 'security', 'parameters', 'requestBody', 'responses',
            ])));
        }

        return [
            'operations' => $routes,
            'schemas' => self::contractData($spec['components']['schemas'] ?? [], true),
        ];
    }

    public static function read(string $path): array
    {
        return json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
    }

    private static function contractData(array $node, bool $namedEntries = false): array
    {
        foreach ($node as $key => $item) {
            if (! $namedEntries && in_array($key, ['example', 'examples', 'description', 'title', 'summary', 'externalDocs'], true)) {
                unset($node[$key]);
            } elseif (is_array($item)) {
                $node[$key] = self::contractData($item, in_array($key, ['properties', 'schemas', 'headers'], true));
            } elseif ($key === 'name' && ($node['in'] ?? '') === 'header') {
                $node[$key] = strtolower($item);
            }
        }
        if (! array_is_list($node)) {
            ksort($node);
        }

        return $node;
    }
}
