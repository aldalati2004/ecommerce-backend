<?php

namespace Tests\Database;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tests\Support\TestDatabase;

class TestDatabaseSafetyTest extends TestCase
{
    public static function unsafeTargets(): array
    {
        return [
            'external host' => ['db.example.test', 'ecommerce_ci_test', 'phase02'],
            'production-style database' => ['127.0.0.1', 'Ecommerce', 'phase02'],
            'default administrator' => ['127.0.0.1', 'ecommerce_ci_test', 'postgres'],
        ];
    }

    #[DataProvider('unsafeTargets')]
    public function test_postgres_check_rejects_unsafe_targets_before_connecting(string $host, string $database, string $username): void
    {
        $settings = [
            'PHASE02_PG_HOST' => $host,
            'PHASE02_PG_PORT' => '5432',
            'PHASE02_PG_DATABASE' => $database,
            'PHASE02_PG_USERNAME' => $username,
            'PHASE02_PG_PASSWORD' => 'test-fixture',
        ];
        $original = [];
        foreach ($settings as $name => $value) {
            $original[$name] = getenv($name);
            putenv($name.'='.$value);
        }
        try {
            $this->expectException(RuntimeException::class);
            $this->expectExceptionMessage('local dedicated ecommerce_*_test database');
            TestDatabase::postgres('PHASE02_PG_DATABASE');
        } finally {
            foreach ($original as $name => $value) {
                putenv($value === false ? $name : $name.'='.$value);
            }
        }
    }
}
