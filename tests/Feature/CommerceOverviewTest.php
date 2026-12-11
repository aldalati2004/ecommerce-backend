<?php

namespace Tests\Feature;

use App\Domain\Reports\CommerceOverview;
use App\Models\SaleOrders;
use App\Models\ShippingMethods;
use App\Models\Store;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Audit\Support\AuditFixtures;
use Tests\TestCase;

class CommerceOverviewTest extends TestCase
{
    use AuditFixtures, RefreshDatabase;

    public static function changes(): array
    {
        return [
            [125, 100, ['kind' => 'up', 'percent' => '25.0']],
            [80, 100, ['kind' => 'down', 'percent' => '-20.0']],
            [100, 100, ['kind' => 'steady']],
            [0, 0, ['kind' => 'steady']],
            [125, 0, ['kind' => 'no_baseline']],
            [125, null, ['kind' => 'missing']],
        ];
    }

    #[DataProvider('changes')]
    public function test_comparison_outcomes(int $value, ?int $baseline, array $expected): void
    {
        $this->assertSame($expected, CommerceOverview::trend($value, $baseline));
    }

    public function test_platform_metrics_keep_currencies_separate_and_reject_foreign_store_access(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $this->travelTo(CarbonImmutable::parse('2026-12-07 12:00:00', 'Asia/Damascus'));
        $main = Store::where('slug', Store::DEFAULT_SLUG)->sole();
        $other = Store::create(['name' => 'Second Store', 'slug' => 'second']);
        $other->branches()->create(['name' => 'Second Branch', 'slug' => 'main']);
        $manager = User::factory()->create(['store_id' => $main->id])->assignRole('admin');
        $main->forceFill(['manager_id' => $manager->id])->save();
        $owner = User::factory()->create()->assignRole('super_admin');
        $this->record($main, '2026-12-05 09:00:00', '125', 'USD');
        $this->record($main, '2026-11-28 09:00:00', '100', 'USD');
        $this->record($other, '2026-12-02 09:00:00', '700000', 'SYP');

        Sanctum::actingAs($owner);
        $this->getJson('/api/admin/overview?period=7d&currency=USD')->assertOk()
            ->assertJsonPath('metrics.sales', ['125.0000', '100.0000'])
            ->assertJsonPath('metrics.orders', [2, 1])
            ->assertJsonPath('metrics.buyers', [1, 1])
            ->assertJsonPath('trends.sales.percent', '25.0')
            ->assertJsonPath('series.5.date', '2026-12-05')
            ->assertJsonPath('series.5.sales', '125.0000')
            ->assertJsonPath('top_products.0.units', 2)
            ->assertJsonStructure(['top_products' => [['id', 'name', 'units', 'image']]]);
        $this->getJson('/api/admin/overview?period=7d&currency=SYP')->assertOk()
            ->assertJsonPath('metrics.sales.0', '700000.0000')->assertJsonPath('metrics.orders.0', 2);
        $this->getJson('/api/admin/overview?branch_slug=main')->assertUnprocessable();
        $this->getJson('/api/admin/overview?period=180d')->assertUnprocessable();
        Sanctum::actingAs($manager);
        $this->getJson('/api/admin/overview?store_slug=second')->assertForbidden();
        $this->getJson('/api/admin/overview?branch_slug=another')->assertNotFound();
        $this->getJson('/api/admin/overview?period=7d')->assertOk()->assertJsonPath('metrics.orders.0', 1);
    }

    public function test_today_compares_up_to_the_same_local_time_yesterday(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $this->travelTo(CarbonImmutable::parse('2026-12-07 12:00:00', 'Asia/Damascus'));
        $store = Store::where('slug', Store::DEFAULT_SLUG)->sole();
        $this->record($store, '2026-12-07 11:10:00', '80', 'USD');
        $this->record($store, '2026-12-06 11:10:00', '100', 'USD');
        $this->record($store, '2026-12-06 12:30:00', '50', 'USD');
        Sanctum::actingAs(User::factory()->create()->assignRole('super_admin'));
        $this->getJson('/api/admin/overview?period=today')->assertOk()
            ->assertJsonPath('metrics.sales', ['80.0000', '100.0000'])
            ->assertJsonPath('trends.sales.percent', '-20.0')
            ->assertJsonPath('window.previous_to', '2026-12-06T12:00:00+03:00');
    }

    private function record(Store $store, string $localDate, string $amount, string $currency): void
    {
        $date = CarbonImmutable::parse($localDate, 'Asia/Damascus')->utc();
        $branch = $store->branches()->where('slug', 'main')->sole();
        $user = User::factory()->create();
        $address = $user->address()->create(['address_line' => 'Test', 'city' => 'Damascus', 'country' => 'Syria', 'postal_code' => '00000']);
        $shipping = ShippingMethods::forceCreate(['store_id' => $store->id, 'name' => 'Shipping '.$user->id, 'cost' => 0, 'estimated_days' => 2]);
        $order = SaleOrders::forceCreate(['store_id' => $store->id, 'branch_id' => $branch->id, 'user_id' => $user->id,
            'address_id' => $address->id, 'shipping_method_id' => $shipping->id, 'status' => 'paid', 'currency_code' => $currency,
            'shipping_cost' => 0, 'total' => $amount, 'total_local' => $amount, 'created_at' => $date]);
        $method = $store->paymentMethods()->firstOrCreate(['name' => 'cash']);
        $order->payment()->forceCreate(['store_id' => $store->id, 'branch_id' => $branch->id,
            'payment_method_id' => $method->id, 'status' => 'paid', 'amount' => $amount, 'currency_code' => $currency, 'paid_at' => $date]);
        [$variant, , $product] = $this->auditVariant();
        $product->forceFill(['store_id' => $store->id])->save();
        $variant->forceFill(['store_id' => $store->id])->save();
        $order->sale_order_items()->create([
            'product_variant_id' => $variant->id, 'product_name' => $product->name, 'sku' => $variant->sku,
            'quantity' => 2, 'unit_price' => $amount, 'currency_code' => $currency,
        ]);
    }
}
