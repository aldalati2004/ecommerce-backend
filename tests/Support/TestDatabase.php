<?php

namespace Tests\Support;

use Illuminate\Foundation\Application;
use RuntimeException;

final class TestDatabase
{
    public static function configure(Application $application): void
    {
        if (! $application->environment('testing') || $application->configurationIsCached()) {
            throw new RuntimeException('Tests require APP_ENV=testing and uncached Laravel configuration.');
        }

        $driver = getenv('PHASE02_TEST_DB') ?: 'sqlite';
        $connection = match ($driver) {
            'sqlite' => self::sqlite(),
            'pgsql' => self::postgres('PHASE02_PG_DATABASE'),
            default => throw new RuntimeException('PHASE02_TEST_DB must be sqlite or pgsql.'),
        };

        $application['config']->set([
            'database.default' => $driver,
            'database.connections' => [$driver => $connection],
        ]);

        static $reported = [];
        if (! isset($reported[$driver])) {
            fwrite(STDERR, 'Test database: '.($driver === 'pgsql' ? 'PostgreSQL '.$connection['database'] : 'SQLite in memory').PHP_EOL);
            $reported[$driver] = true;
        }
    }

    public static function sqlite(): array
    {
        return ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true];
    }

    public static function postgres(string $databaseVariable): array
    {
        $host = self::required('PHASE02_PG_HOST');
        $port = self::required('PHASE02_PG_PORT');
        $database = self::required($databaseVariable);
        $username = self::required('PHASE02_PG_USERNAME');
        $password = getenv('PHASE02_PG_PASSWORD');

        if (! in_array($host, ['localhost', '127.0.0.1', '::1'], true)
            || ! preg_match('/\Aecommerce_[a-z0-9_]+_test\z/', $database)
            || ! ctype_digit($port) || (int) $port < 1 || (int) $port > 65535
            || strcasecmp($username, 'postgres') === 0 || $password === false) {
            throw new RuntimeException('PostgreSQL tests require a local dedicated ecommerce_*_test database, test role, port and explicit password.');
        }
        if ($databaseVariable === 'PHASE02_PG_HISTORY_DATABASE' && $database === self::required('PHASE02_PG_DATABASE')) {
            throw new RuntimeException('Migration history tests require a separate empty PostgreSQL test database.');
        }

        return [
            'driver' => 'pgsql', 'host' => $host, 'port' => $port, 'database' => $database,
            'username' => $username, 'password' => $password, 'charset' => 'utf8',
            'prefix' => '', 'search_path' => 'public', 'sslmode' => 'prefer',
        ];
    }

    private static function required(string $variable): string
    {
        $value = getenv($variable);
        if (! is_string($value) || $value === '') {
            throw new RuntimeException('Missing test database setting: '.$variable);
        }

        return $value;
    }
}
