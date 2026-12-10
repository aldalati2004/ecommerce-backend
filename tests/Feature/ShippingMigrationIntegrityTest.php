<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use LogicException;
use RuntimeException;
use Tests\TestCase;

class ShippingMigrationIntegrityTest extends TestCase
{
    private const RENAMED = '2026_10_15_040000_create_shipping_methods_table';

    private const LEGACY = '2026_10_15_045246_create_shipping_methods_table';

    protected function setUp(): void
    {
        parent::setUp();

        $postgresUrl = getenv('PHASE01_TEST_POSTGRES_URL');
        $connection = $postgresUrl
            ? array_replace(config('database.connections.pgsql'), ['url' => $postgresUrl])
            : ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true];

        config(['database.connections.phase01' => $connection]);
        DB::setDefaultConnection('phase01');

        if ($postgresUrl) {
            $this->assertSame('pgsql', DB::getDriverName());
            $this->assertFalse(Schema::hasTable('migrations'), 'Use an empty, disposable PostgreSQL database.');
            DB::beginTransaction();
        }
    }

    protected function tearDown(): void
    {
        if (config('database.default') === 'phase01' && DB::transactionLevel() > 0) {
            DB::rollBack(0);
        }

        parent::tearDown();
    }

    public function test_fresh_installation_runs_in_order_and_renamed_history_is_repeatable(): void
    {
        $this->migrate();
        $this->assertDatabaseHas('migrations', ['migration' => self::RENAMED]);
        $shippingId = $this->shippingWithOrder();
        $this->assertShippingForeignKey();

        $historyCount = DB::table('migrations')->count();
        $this->migrate();

        $this->assertDatabaseCount('migrations', $historyCount);
        $this->assertDatabaseHas('sale_orders', ['shipping_method_id' => $shippingId]);
    }

    public function test_original_history_preserves_legacy_shipping_and_orders_during_an_upgrade(): void
    {
        $this->startLegacyDatabase();
        $this->migrate(['database/migrations/2026_10_15_042802_create_sale_orders_table.php']);
        $shippingId = $this->shippingWithOrder();

        $this->migrate();
        $this->migrate();

        $this->assertDatabaseHas('migrations', ['migration' => self::LEGACY]);
        $this->assertSame(1, DB::table('migrations')->where('migration', self::RENAMED)->count());
        $this->assertDatabaseHas('shipping_methods', ['id' => $shippingId, 'name' => 'Existing shipping']);
        $this->assertDatabaseHas('sale_orders', ['shipping_method_id' => $shippingId, 'shipping_cost' => '12.34']);
        $this->assertShippingForeignKey();

        try {
            $this->shippingMigration()->down();
            $this->fail('Shipping rollback must stop before dropping the legacy table.');
        } catch (LogicException $exception) {
            $this->assertStringContainsString('forward-only', $exception->getMessage());
        }

        $this->assertDatabaseHas('sale_orders', ['shipping_method_id' => $shippingId]);
        $this->assertDatabaseHas('shipping_methods', ['id' => $shippingId]);
    }

    public function test_original_history_is_recognized_when_store_isolation_has_already_run(): void
    {
        $this->migrate();
        $shippingId = $this->shippingWithOrder();
        DB::table('migrations')->where('migration', self::RENAMED)->update(['migration' => self::LEGACY]);

        $this->migrate();

        $this->assertDatabaseHas('migrations', ['migration' => self::RENAMED]);
        $this->assertDatabaseHas('shipping_methods', ['id' => $shippingId, 'store_id' => 1]);
        $this->assertDatabaseHas('sale_orders', ['shipping_method_id' => $shippingId]);
    }

    public function test_incompatible_legacy_table_is_not_silently_adopted(): void
    {
        $this->startLegacyDatabase();
        Schema::table('shipping_methods', fn ($table) => $table->dropUnique(['name']));

        try {
            $this->migrate();
            $this->fail('Migration accepted an incompatible legacy table.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('Incompatible shipping_methods keys or cost default', $exception->getMessage());
        }

        $this->assertDatabaseMissing('migrations', ['migration' => self::RENAMED]);
        $this->assertTrue(Schema::hasTable('shipping_methods'));
    }

    public function test_shipping_table_without_matching_history_is_not_adopted(): void
    {
        $this->startLegacyDatabase();
        DB::table('migrations')->where('migration', self::LEGACY)->delete();

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('without the original migration in the ledger');
        $this->migrate();
    }

    private function migrate(array $paths = []): void
    {
        $arguments = $paths ? ['--path' => $paths] : [];
        $this->assertSame(0, Artisan::call('migrate', ['--force' => true, ...$arguments]), Artisan::output());
    }

    private function startLegacyDatabase(): void
    {
        $this->migrate([
            'database/migrations/0001_01_01_000000_create_users_table.php',
            'database/migrations/2026_10_13_115800_create_addresses_table.php',
        ]);
        // The original migration created the same table. Record that historical name only in this test database.
        $this->shippingMigration()->up();
        app('migration.repository')->log(self::LEGACY, 1);
    }

    private function shippingMigration()
    {
        return require database_path('migrations/'.self::RENAMED.'.php');
    }

    private function shippingWithOrder(): int
    {
        $user = DB::table('users')->insertGetId([
            'f_name' => 'Test', 'l_name' => 'Buyer', 'email' => 'legacy-buyer@example.test', 'password' => 'placeholder',
        ]);
        $address = DB::table('addresses')->insertGetId([
            'user_id' => $user, 'address_line' => 'Legacy', 'city' => 'Test', 'country' => 'Test', 'postal_code' => '00000',
        ]);
        $shipping = DB::table('shipping_methods')->insertGetId([
            'name' => 'Existing shipping', 'cost' => '12.34', 'estimated_days' => 2,
        ]);
        DB::table('sale_orders')->insert([
            'user_id' => $user, 'address_id' => $address, 'shipping_method_id' => $shipping,
            'shipping_cost' => '12.34', 'total' => '99.00',
        ]);

        return $shipping;
    }

    private function assertShippingForeignKey(): void
    {
        $this->assertTrue(collect(Schema::getForeignKeys('sale_orders'))->contains(fn (array $key) => $key['columns'] === ['shipping_method_id']
                && $key['foreign_table'] === 'shipping_methods' && $key['foreign_columns'] === ['id']));
    }
}
