<?php

namespace Tests\Support;

use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Assert;
use stdClass;

final class ResponseEvidence
{
    public static function verify(TestResponse $response, string $test): void
    {
        $route = $response->baseRequest?->route();
        $method = $response->baseRequest?->getMethod();
        $status = $response->getStatusCode();
        if ($route === null || ! str_starts_with($route->uri(), 'api/') || $method === 'HEAD' || $status < 200 || $status >= 300) {
            return;
        }
        static $spec;
        $spec ??= ApiSurface::read(storage_path('api-docs/api-docs.json'));
        $operation = $spec['paths']['/'.$route->uri()][strtolower($method)] ?? null;
        $key = $method.' /'.$route->uri().' '.$status;
        $type = explode(';', $response->headers->get('Content-Type', ''))[0];
        $body = $response->getContent();

        if ($target = getenv('PHASE02_RESPONSE_EVIDENCE')) {
            $shape = match (true) {
                $body === '' => ['type' => 'empty'],
                $type === 'application/json' => self::shape(json_decode($body, flags: JSON_THROW_ON_ERROR)),
                default => ['type' => 'binary'],
            };
            // Keep only the route template, response shape and source test.
            file_put_contents($target, json_encode([
                'operation' => $method.' /'.$route->uri(),
                'status' => $status,
                'media' => $type,
                'shape' => $shape,
                'test' => $test,
            ], JSON_THROW_ON_ERROR)."\n", FILE_APPEND | LOCK_EX);
        }

        if ($operation === null) {
            return;
        }
        Assert::assertArrayHasKey($status, $operation['responses'], "{$key}: undocumented success status.");
        if ($status === 204) {
            Assert::assertSame('', $body, "{$key}: expected an empty body.");

            return;
        }
        $media = $operation['responses'][$status]['content'] ?? [];
        $reviewed = array_filter($media, fn (array $entry) => str_starts_with($entry['schema']['$ref'] ?? '', '#/components/schemas/Reviewed')
            || ($entry['schema']['format'] ?? '') === 'binary');
        if ($reviewed === []) {
            return;
        }
        Assert::assertArrayHasKey($type, $media, "{$key}: undocumented media type {$type}.");
        $schema = $media[$type]['schema'];
        if (($schema['format'] ?? '') === 'binary') {
            Assert::assertNotSame('', $body, "{$key}: expected a file response.");

            return;
        }
        Assert::assertSame([], self::schemaErrors(json_decode($body, flags: JSON_THROW_ON_ERROR), $schema, $spec), $key);
    }

    public static function schemaErrors(mixed $value, array $schema, array $spec, string $at = '$'): array
    {
        if (isset($schema['$ref'])) {
            return self::schemaErrors($value, ApiSurface::reference($spec, $schema['$ref']), $spec, $at);
        }
        if (isset($schema['anyOf'])) {
            return array_any($schema['anyOf'], fn (array $option) => self::schemaErrors($value, $option, $spec, $at) === [])
                ? [] : ["{$at} does not match any documented type"];
        }
        if (isset($schema['enum']) && ! in_array($value, $schema['enum'], true)) {
            return ["{$at} is outside the documented enum"];
        }
        if ($value === null && ($schema['nullable'] ?? false)) {
            return [];
        }
        $type = $schema['type'] ?? null;
        $matches = match ($type) {
            'object' => $value instanceof stdClass,
            'array' => is_array($value),
            'integer' => is_int($value),
            'number' => is_int($value) || is_float($value),
            'boolean' => is_bool($value),
            'string' => is_string($value),
            null => true,
            default => false,
        };
        if (! $matches) {
            return ["{$at} expected {$type}"];
        }
        $errors = [];
        if ($type === 'object') {
            foreach ($schema['required'] ?? [] as $required) {
                if (! property_exists($value, $required)) {
                    $errors[] = "{$at}.{$required} is required";
                }
            }
            foreach (get_object_vars($value) as $key => $child) {
                $property = $schema['properties'][$key] ?? $schema['additionalProperties'] ?? [];
                if ($property === false) {
                    $errors[] = "{$at}.{$key} is not documented";
                } elseif (is_array($property)) {
                    array_push($errors, ...self::schemaErrors($child, $property, $spec, "{$at}.{$key}"));
                }
            }
        } elseif ($type === 'array' && isset($schema['items'])) {
            foreach ($value as $index => $child) {
                array_push($errors, ...self::schemaErrors($child, $schema['items'], $spec, "{$at}.{$index}"));
            }
        }

        return $errors;
    }

    private static function shape(mixed $value): array
    {
        if ($value instanceof stdClass) {
            return ['type' => 'object', 'fields' => array_map(self::shape(...), get_object_vars($value))];
        }
        if (is_array($value)) {
            $shapes = array_map(self::shape(...), $value);
            $unique = [];
            foreach ($shapes as $shape) {
                $unique[json_encode($shape, JSON_THROW_ON_ERROR)] = $shape;
            }

            return ['type' => 'array', 'elements' => array_values($unique)];
        }

        return ['type' => match (gettype($value)) {
            'double' => 'number',
            'NULL' => 'null',
            default => gettype($value),
        }];
    }
}
