<?php

namespace Tests\Database;

use App\Domain\Orders\OrderAddressSnapshot;
use App\Models\Address;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\Support\TestDatabase;
use Tests\TestCase;

class HistoricalOrderAddressUpgradeTest extends TestCase
{
    private const MIGRATION = '2026_12_11_000001_snapshot_order_shipping_addresses.php';

    protected function setUp(): void
    {
        parent::setUp();
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('Requires the isolated PostgreSQL migration history database.');
        }

        config(['database.connections.address_history' => TestDatabase::postgres('PHASE02_PG_HISTORY_DATABASE')]);
        DB::setDefaultConnection('address_history');
        $this->assertSame([], Schema::getTables('public'), 'The PostgreSQL migration history database must be empty.');
        DB::beginTransaction();
        $paths = array_filter(glob(database_path('migrations/*.php')), fn (string $path) => basename($path) < self::MIGRATION);
        $this->migrate(array_values($paths));
        $this->assertFalse(Schema::hasColumn('sale_orders', 'address_snapshot'));
    }

    protected function tearDown(): void
    {
        if (DB::getDefaultConnection() === 'address_history' && DB::transactionLevel() > 0) {
            DB::rollBack(0);
        }

        parent::tearDown();
    }

    public function test_actual_postgres_upgrade_crosses_batches_preserving_every_order_and_payment(): void
    {
        [$customer, $addresses, $orders] = $this->history(1211);
        $beforeOrders = DB::table('sale_orders')->orderBy('id')->get();
        $beforePayments = DB::table('payments')->orderBy('id')->get();

        $this->migrate([database_path('migrations/'.self::MIGRATION)]);
        $this->assertDatabaseHas('migrations', ['migration' => pathinfo(self::MIGRATION, PATHINFO_FILENAME)]);
        $after = DB::table('sale_orders')->orderBy('id')->get();
        $this->assertCount(1211, $after);
        $this->assertEquals($beforeOrders->all(), $after->map(function ($order) {
            $attributes = clone $order;
            unset($attributes->address_snapshot);

            return $attributes;
        })->all());
        $this->assertEquals($beforePayments->all(), DB::table('payments')->orderBy('id')->get()->all());
        $captured = 0;
        foreach ($after as $order) {
            if ($order->address_id === $addresses['foreign']) {
                $this->assertNull($order->address_snapshot);

                continue;
            }
            $snapshot = json_decode($order->address_snapshot, true, flags: JSON_THROW_ON_ERROR);
            $this->assertSame('backfill_current_address', $snapshot['source']);
            $this->assertSame($order->address_id === $addresses['archived'] ? 'Archived address' : 'Shared address', $snapshot['address']['city']);
            $captured++;
        }
        $this->assertGreaterThan(1000, $captured);

        Address::findOrFail($addresses['shared'])->update(['city' => 'Changed afterwards']);
        Address::findOrFail($addresses['shared'])->delete();
        $this->migrate([database_path('migrations/'.self::MIGRATION)]);
        $this->assertSame($after->pluck('address_snapshot')->all(), DB::table('sale_orders')->orderBy('id')->pluck('address_snapshot')->all());
        Sanctum::actingAs(User::findOrFail($customer));
        $this->getJson("/api/my-orders/{$orders[1]}")->assertOk()->assertJsonPath('address.city', 'Shared address');
        $this->getJson("/api/my-orders/{$orders[0]}")->assertOk()->assertJsonPath('address', null)->assertJsonMissingPath('address_snapshot');
    }

    public function test_postgres_upgrade_resumes_a_partial_backfill_and_preserves_existing_provenance(): void
    {
        [, $addresses, $orders] = $this->history(509);
        Schema::table('sale_orders', fn (Blueprint $table) => $table->json('address_snapshot')->nullable());
        $address = Address::findOrFail($addresses['shared']);
        $saved = OrderAddressSnapshot::capture($address, 'checkout');
        DB::table('sale_orders')->where('id', $orders[1])->update(['address_snapshot' => json_encode($saved, JSON_THROW_ON_ERROR)]);
        $address->update(['city' => 'Current at resume']);
        $this->migrate([database_path('migrations/'.self::MIGRATION)]);

        $this->assertEquals($saved, $this->snapshot($orders[1]));
        $this->assertSame('backfill_current_address', $this->snapshot($orders[2])['source']);
        $this->assertSame('Current at resume', $this->snapshot($orders[2])['address']['city']);
        $this->assertNull($this->snapshot($orders[0]));
        $migration = require database_path('migrations/'.self::MIGRATION);
        $migration->up();
        $this->assertEquals($saved, $this->snapshot($orders[1]));
        $this->assertSame('Current at resume', $this->snapshot($orders[2])['address']['city']);
    }

    private function snapshot(int $id): ?array
    {
        $value = DB::table('sale_orders')->where('id', $id)->value('address_snapshot');

        return $value === null ? null : json_decode($value, true, flags: JSON_THROW_ON_ERROR);
    }

    private function migrate(array $paths): void
    {
        $this->assertSame(0, Artisan::call('migrate', ['--force' => true, '--realpath' => true, '--path' => $paths]), Artisan::output());
    }

    private function history(int $count): array
    {
        $customer = User::factory()->create();
        $other = User::factory()->create();
        $attributes = ['address_line' => 'Street', 'country' => 'SY', 'postal_code' => '1000'];
        $addresses = [
            'shared' => Address::create([...$attributes, 'user_id' => $customer->id, 'city' => 'Shared address'])->id,
            'archived' => Address::create([...$attributes, 'user_id' => $customer->id, 'city' => 'Archived address'])->id,
            'foreign' => Address::create([...$attributes, 'user_id' => $other->id, 'city' => 'Other customer'])->id,
        ];
        Address::findOrFail($addresses['archived'])->delete();
        $timestamps = ['created_at' => now()->subYears(2), 'updated_at' => now()->subYear()];
        $shipping = DB::table('shipping_methods')->insertGetId(['name' => 'Historic delivery', 'cost' => '12.34', 'estimated_days' => 3, ...$timestamps]);
        $payment = DB::table('payment_methods')->insertGetId(['name' => 'Historic cash', ...$timestamps]);
        $ids = [];
        $orders = [];
        $payments = [];
        foreach (range(0, $count - 1) as $offset) {
            $id = 1000 + $offset;
            $ids[] = $id;
            $address = match ($offset % 8) {
                0 => 'foreign',
                7 => 'archived',
                default => 'shared',
            };
            $amount = $offset % 2 === 0 ? '109.99' : '225.45';
            $orders[] = [
                'id' => $id, 'user_id' => $customer->id, 'address_id' => $addresses[$address],
                'shipping_method_id' => $shipping, 'shipping_cost' => '12.34', 'total' => $amount,
                'total_usd' => $amount, 'total_local' => $amount, 'currency_code' => 'USD',
                'status' => $offset % 2 === 0 ? 'pending' : 'delivered', ...$timestamps,
            ];
            $payments[] = [
                'sale_order_id' => $id, 'payment_method_id' => $payment, 'amount' => $amount,
                'amount_usd' => $amount, 'currency_code' => 'USD', 'status' => $offset % 2 === 0 ? 'pending' : 'paid', ...$timestamps,
            ];
        }
        foreach (array_chunk($orders, 200) as $chunk) {
            DB::table('sale_orders')->insert($chunk);
        }
        foreach (array_chunk($payments, 200) as $chunk) {
            DB::table('payments')->insert($chunk);
        }

        return [$customer->id, $addresses, $ids];
    }
}
