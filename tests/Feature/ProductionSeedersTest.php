<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ProductionSeedersTest extends TestCase
{
    use RefreshDatabase;

    public function test_production_initializes_only_system_records_and_can_run_twice(): void
    {
        $this->app->instance('env', 'production');
        $this->initialize();
        $this->initialize();

        foreach (['users', 'addresses', 'products', 'categories', 'brands', 'inventories', 'shipping_methods'] as $table) {
            $this->assertDatabaseEmpty($table);
        }
        $this->assertDatabaseCount('stores', 1);
        $this->assertDatabaseCount('store_branches', 1);
        $this->assertDatabaseCount('roles', 6);
        $this->assertTrue(Role::findByName('admin', 'web')->hasPermissionTo('create products'));
        $this->assertTrue(Role::findByName('store_staff', 'web')->hasPermissionTo('confirm payment'));
        $this->assertDatabaseCount('currencies', 1);
        $this->assertDatabaseHas('currencies', ['code' => 'USD', 'is_base' => true, 'rate' => 1]);
        $this->assertDatabaseCount('payment_methods', 3);
        $this->assertDatabaseHas('payment_methods', ['code' => 'cash', 'is_active' => true]);
        $this->assertDatabaseHas('payment_methods', ['code' => 'sham_cash', 'is_active' => false]);
        $this->assertDatabaseHas('payment_methods', ['code' => 'visa_test', 'is_active' => false]);
        $this->assertDatabaseMissing('payment_methods', ['name' => 'Bank Transfer']);
    }

    public function test_production_reseeding_preserves_existing_passwords_role_grants_and_merchant_settings(): void
    {
        $this->app->instance('env', 'production');
        $this->initialize();
        $account = User::factory()->create()->assignRole('admin');
        $originalHash = $account->password;
        $customPermission = Permission::findOrCreate('merchant fixture permission', 'web');
        $admin = Role::findByName('admin', 'web');
        $admin->givePermissionTo($customPermission);
        $admin->revokePermissionTo('create products');
        Role::findByName('store_staff', 'web')->givePermissionTo($customPermission);

        DB::table('currencies')->where('code', 'USD')->update(['name' => 'Merchant base']);
        DB::table('currencies')->insert(['store_id' => 1, 'code' => 'SYP', 'name' => 'Merchant SYP', 'rate' => 9876.50]);
        DB::table('payment_methods')->where('code', 'cash')->update([
            'name' => 'Merchant cash', 'is_active' => false, 'deleted_at' => now(),
        ]);
        DB::table('payment_methods')->where('code', 'sham_cash')->update([
            'description' => 'Merchant transfer', 'is_active' => true, 'qr_path' => 'private-fixture.png',
        ]);
        $otherStore = DB::table('stores')->insertGetId(['name' => 'Other merchant', 'slug' => 'other-merchant']);
        DB::table('currencies')->insert(['store_id' => $otherStore, 'code' => 'USD', 'name' => 'Other base']);
        DB::table('payment_methods')->insert([
            'store_id' => $otherStore, 'name' => 'Other payment', 'description' => 'Other merchant settings', 'is_active' => true,
        ]);

        $this->initialize();

        $this->assertSame($originalHash, $account->fresh()->password);
        $this->assertDatabaseCount('users', 1);
        $this->assertTrue($admin->fresh()->hasPermissionTo($customPermission));
        $this->assertFalse($admin->fresh()->hasPermissionTo('create products'));
        $this->assertTrue(Role::findByName('store_staff', 'web')->hasPermissionTo($customPermission));
        $this->assertDatabaseHas('currencies', ['code' => 'USD', 'name' => 'Merchant base']);
        $this->assertDatabaseHas('currencies', ['code' => 'SYP', 'rate' => 9876.50]);
        $this->assertDatabaseMissing('currencies', ['code' => 'EUR']);
        $this->assertDatabaseHas('payment_methods', ['code' => 'cash', 'name' => 'Merchant cash', 'is_active' => false]);
        $this->assertTrue(DB::table('payment_methods')->where('code', 'cash')->whereNotNull('deleted_at')->exists());
        $this->assertDatabaseHas('payment_methods', [
            'code' => 'sham_cash', 'description' => 'Merchant transfer', 'is_active' => true, 'qr_path' => 'private-fixture.png',
        ]);
        $this->assertDatabaseHas('currencies', ['store_id' => $otherStore, 'code' => 'USD', 'name' => 'Other base']);
        $this->assertSame(1, DB::table('payment_methods')->where('store_id', $otherStore)->count());
    }

    public function test_direct_demo_seeders_fail_closed_in_production_and_staging(): void
    {
        $seeders = [
            'DemoDataSeeder', 'AdminUserSeeder', 'UserSeeder', 'AddressSeeder', 'BrandSeeder',
            'CategorySeeder', 'InventorySeeder', 'ProductSeeder', 'ProductVariantSeeder',
            'ShippingMethodSeeder', 'SpecificationSeeder', 'VariantSpecificationSeeder',
        ];
        foreach (['production', 'staging'] as $environment) {
            $this->app->instance('env', $environment);
            foreach ($seeders as $seeder) {
                try {
                    Artisan::call('db:seed', ['--class' => $seeder, '--force' => true]);
                    $this->fail("The {$seeder} command was accepted in {$environment}.");
                } catch (RuntimeException $exception) {
                    $this->assertStringContainsString('Demo data may only be seeded', $exception->getMessage());
                }
            }
        }
        $this->assertDatabaseEmpty('users');
        $this->assertDatabaseEmpty('products');
        $this->assertDatabaseEmpty('currencies');
    }

    public function test_demo_seeding_is_still_available_locally(): void
    {
        $this->app->instance('env', 'local');
        $this->seed(DemoDataSeeder::class);

        $this->assertTrue(DB::table('users')->exists());
        $this->assertTrue(DB::table('products')->exists());
        $this->assertDatabaseHas('payment_methods', ['name' => 'Bank Transfer']);
    }

    private function initialize(): void
    {
        $this->artisan('db:seed', ['--class' => DatabaseSeeder::class, '--force' => true])->assertSuccessful();
    }
}
