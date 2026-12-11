<?php

namespace Tests\Database;

use App\Models\Invoices;
use App\Models\OrderNotification;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\SaleOrders;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;
use Tests\Audit\Support\AuditFixtures;
use Tests\TestCase;

class PostgresCommerceConcurrencyTest extends TestCase
{
    use AuditFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        if (DB::connection()->getDriverName() !== 'pgsql') {
            $this->markTestSkipped('Requires independent PostgreSQL row locks.');
        }
        // Other suites use a wrapping transaction. The HTTP workers need committed fixtures.
        $this->artisan('migrate:fresh', ['--database' => 'pgsql', '--force' => true])->assertSuccessful();
        $this->beforeApplicationDestroyed(function () {
            // Old migrations include forward-only changes, so clean the protected test schema directly.
            $this->artisan('db:wipe', ['--database' => 'pgsql', '--force' => true])->assertSuccessful();
            RefreshDatabaseState::$migrated = false;
        });
    }

    public function test_competing_buyers_cannot_oversell_the_last_unit(): void
    {
        $this->auditSeedCurrency();
        [$variant, $inventory] = $this->auditVariant(stock: 1);
        $calls = [];
        foreach ([$this->auditUser(), $this->auditUser()] as $buyer) {
            $this->auditCart($buyer, $variant, 1);
            $calls[] = $this->checkoutCall($buyer);
        }

        $this->assertStatuses([200, 422], $this->race('inventories', [$inventory->id], ...$calls));
        $this->assertSame(0, $inventory->fresh()->quantity);
        $this->assertSame(1, SaleOrders::count());
        $this->assertSame(1, Payment::count());
        $this->assertDatabaseCount('sale_order_items', 1);
        $this->assertDatabaseCount('cart_items', 1);
        $this->assertDatabaseCount('invoices', 0);
        $this->assertSame(1, OrderNotification::where('type', 'order_placed')->count());
    }

    public function test_two_checkouts_of_the_same_cart_create_one_order(): void
    {
        $this->auditSeedCurrency();
        [$variant, $inventory] = $this->auditVariant(stock: 3);
        $buyer = $this->auditUser();
        $cart = $this->auditCart($buyer, $variant, 1);
        $call = $this->checkoutCall($buyer);

        $this->assertStatuses([200, 422], $this->race('carts', [$cart->id], $call, $call));
        $this->assertSame(1, SaleOrders::count());
        $this->assertSame(1, Payment::count());
        $this->assertDatabaseCount('cart_items', 0);
        $this->assertSame(2, $inventory->fresh()->quantity);
    }

    public function test_concurrent_cancellations_restock_once(): void
    {
        $buyer = $this->auditUser();
        $order = $this->auditOrder($buyer, ['invoice' => false]);
        $inventory = $order->sale_order_items()->sole()->productVariant->inventory;
        $before = $inventory->quantity;
        $call = $this->callFor($buyer, 'PATCH', "/api/my-orders/{$order->id}/cancel");

        $this->assertStatuses([200, 422], $this->race('sale_orders', [$order->id], $call, $call));
        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame($before + 2, $inventory->fresh()->quantity);
        $this->assertSame('pending', $order->payment()->sole()->status);
        $this->assertSame(1, OrderNotification::where('type', 'order_cancelled')->count());
        $this->assertDatabaseEmpty('invoices');
    }

    public function test_two_confirmations_issue_the_same_invoice_and_single_notification(): void
    {
        $order = $this->auditOrder($this->auditUser(), ['invoice' => false]);
        $call = $this->paymentCall($order);
        $responses = $this->race('sale_orders', [$order->id], $call, $call);

        $this->assertStatuses([200, 200], $responses);
        $invoice = Invoices::sole();
        foreach ($responses as $response) {
            $this->assertSame($invoice->id, $response['json']['invoice']['id']);
        }
        $this->assertSame('paid', $order->fresh()->status);
        $this->assertSame('paid', $order->payment()->sole()->status);
        $this->assertSame(1, OrderNotification::where('type', 'payment_confirmed')->count());
    }

    public function test_sham_cash_reference_can_settle_only_one_order_concurrently(): void
    {
        $staff = $this->auditAdmin(['confirm payment']);
        $method = PaymentMethod::withTrashed()->where('code', PaymentMethod::SHAM_CASH)->sole();
        $orders = [$this->auditOrder($this->auditUser(), ['invoice' => false]), $this->auditOrder($this->auditUser(), ['invoice' => false])];
        $submissions = [];
        $confirmations = [];
        foreach ($orders as $order) {
            $payment = $order->payment;
            $payment->forceFill([
                'payment_method_id' => $method->id, 'payment_method_name' => $method->name,
                'payment_method_code' => PaymentMethod::SHAM_CASH, 'merchant_reference' => (string) Str::uuid(),
            ])->save();
            $submissions[] = $this->callFor($order->user, 'POST', "/api/my-orders/{$order->id}/sham-cash/reference", [
                'transfer_reference' => 'RACE-FIXTURE',
            ]);
            $confirmations[] = $this->callFor($staff, 'PATCH', "/api/payments/{$payment->id}/confirm", [
                'transfer_reference' => 'RACE-FIXTURE', 'amount' => '110.00', 'currency_code' => 'USD',
            ]);
        }
        $ids = array_map(fn ($order) => $order->id, $orders);
        $this->assertStatuses([200, 422], $this->race('sale_orders', $ids, ...$submissions));
        $this->assertSame(1, Payment::where('transfer_reference', 'RACE-FIXTURE')->count());
        $this->assertSame(1, OrderNotification::where('type', 'transfer_submitted')->count());
        $this->assertDatabaseEmpty('invoices');
        $this->assertStatuses([200, 422], $this->race('sale_orders', $ids, ...$confirmations));
        $this->assertSame(1, Payment::where('status', 'paid')->where('provider_transaction_id', 'RACE-FIXTURE')->count());
        $this->assertSame(1, SaleOrders::where('status', 'paid')->count());
        $this->assertDatabaseCount('invoices', 1);
        $this->assertSame(1, OrderNotification::where('type', 'payment_confirmed')->count());
    }

    public function test_collection_and_cancellation_cannot_both_win(): void
    {
        $buyer = $this->auditUser();
        $order = $this->auditOrder($buyer, ['invoice' => false]);
        $inventory = $order->sale_order_items()->sole()->productVariant->inventory;
        $before = $inventory->quantity;
        [$collection, $cancel] = $this->race('sale_orders', [$order->id], $this->paymentCall($order),
            $this->callFor($buyer, 'PATCH', "/api/my-orders/{$order->id}/cancel"));
        $this->assertStatuses([200, 422], [$collection, $cancel]);
        $collected = $collection['status'] === 200;
        $this->assertSame($collected ? 'paid' : 'cancelled', $order->fresh()->status);
        $this->assertSame($collected ? 'paid' : 'pending', $order->payment()->sole()->status);
        $this->assertDatabaseCount('invoices', $collected ? 1 : 0);
        $this->assertSame($before + ($collected ? 0 : 2), $inventory->fresh()->quantity);
        $this->assertSame(1, OrderNotification::whereIn('type', ['payment_confirmed', 'order_cancelled'])->count());
    }

    public function test_shipment_and_cancellation_cannot_both_win(): void
    {
        $buyer = $this->auditUser();
        $order = $this->auditOrder($buyer, ['invoice' => false]);
        $order->shipment()->forceCreate(['status' => 'ready']);
        $inventory = $order->sale_order_items()->sole()->productVariant->inventory;
        $before = $inventory->quantity;
        $staff = $this->auditAdmin(['update saleOrder']);
        [$shipment, $cancel] = $this->race('sale_orders', [$order->id],
            $this->callFor($staff, 'PATCH', "/api/saleOrder/{$order->id}/shipment", [
                'status' => 'shipped', 'carrier' => 'Test carrier', 'tracking_number' => 'RACE-123',
            ]),
            $this->callFor($buyer, 'PATCH', "/api/my-orders/{$order->id}/cancel"));
        $this->assertStatuses([200, 422], [$shipment, $cancel]);
        $shipped = $shipment['status'] === 200;
        $this->assertSame($shipped ? 'shipped' : 'cancelled', $order->shipment()->sole()->status);
        $this->assertSame($shipped ? 'pending' : 'cancelled', $order->fresh()->status);
        $this->assertSame('pending', $order->payment()->sole()->status);
        $this->assertSame($before + ($shipped ? 0 : 2), $inventory->fresh()->quantity);
        $this->assertDatabaseEmpty('invoices');
    }

    public function test_concurrent_receipts_and_refunds_have_one_effect_each(): void
    {
        $order = $this->auditOrder($this->auditUser(), ['status' => 'paid', 'payment_status' => 'paid']);
        $order->shipment()->forceCreate(['status' => 'delivered']);
        $item = $order->sale_order_items()->sole();
        $inventory = $item->productVariant->inventory;
        $before = $inventory->quantity;
        $return = $order->returns()->create([
            'sale_order_item_id' => $item->id, 'quantity' => 1, 'reason' => 'Fixture', 'status' => 'approved', 'currency_code' => 'USD',
        ]);
        $staff = $this->auditAdmin(['update saleOrder']);
        $uri = "/api/saleOrder/{$order->id}/returns/{$return->id}";
        $receive = $this->callFor($staff, 'PATCH', $uri, ['status' => 'received', 'restock' => true]);
        $this->assertStatuses([200, 200], $this->race('sale_orders', [$order->id], $receive, $receive));
        $this->assertSame('50.0000', $return->fresh()->refund_amount);
        $this->assertSame($before + 1, $inventory->fresh()->quantity);

        $refund = $this->callFor($staff, 'PATCH', $uri, [
            'status' => 'refunded', 'amount' => '50.00', 'currency_code' => 'USD', 'refund_reference' => 'TEST-RACE-REFUND',
        ]);
        $this->assertStatuses([200, 200], $this->race('sale_orders', [$order->id], $refund, $refund));
        $this->assertSame('TEST-RACE-REFUND', $return->fresh()->refund_reference);
        $this->assertSame('50.0000', $return->fresh()->refund_amount);
        $this->assertSame($before + 1, $inventory->fresh()->quantity);
        $this->assertSame(1, OrderNotification::where('type', 'return_received')->count());
        $this->assertSame(1, OrderNotification::where('type', 'return_refunded')->count());
        $this->assertDatabaseCount('invoices', 1);
    }

    private function checkoutCall(User $buyer): array
    {
        return $this->callFor($buyer, 'POST', '/api/saleOrder', [
            'address_id' => $this->auditAddress($buyer)->id,
            'shipping_method_id' => $this->auditShipping()->id,
        ]);
    }

    private function paymentCall(SaleOrders $order): array
    {
        return $this->callFor($this->auditAdmin(['confirm payment']), 'PATCH', "/api/payments/{$order->payment->id}/confirm", [
            'amount' => $order->payableAmount(), 'currency_code' => $order->currency_code,
        ]);
    }

    private function callFor(User $actor, string $method, string $uri, array $payload = []): array
    {
        return ['token' => $actor->createToken('postgres-race')->plainTextToken, 'method' => $method, 'uri' => $uri, 'payload' => $payload];
    }

    private function assertStatuses(array $expected, array $responses): void
    {
        $this->assertEqualsCanonicalizing($expected, array_column($responses, 'status'), json_encode($responses, JSON_THROW_ON_ERROR));
    }

    private function race(string $table, array $rows, array ...$calls): array
    {
        $connection = DB::connection();
        $connection->beginTransaction();
        $processes = [];
        $names = [];
        try {
            $this->assertCount(count($rows), $connection->table($table)->whereIn('id', $rows)->orderBy('id')->lockForUpdate()->get());
            foreach ($calls as $call) {
                $name = 'phase02-race-'.bin2hex(random_bytes(8));
                $names[] = $name;
                $process = new Process([PHP_BINARY, base_path('tests/Support/postgres-http-worker.php')], base_path(), [
                    'APP_ENV' => 'testing', 'APP_KEY' => 'base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=',
                    'DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => ':memory:', 'DB_URL' => '',
                ], json_encode($call + ['name' => $name], JSON_THROW_ON_ERROR), 20);
                $processes[] = $process;
                $process->start();
            }
            $deadline = hrtime(true) + 12_000_000_000;
            do {
                $connection->selectOne('select pg_stat_clear_snapshot()');
                $blocked = $connection->select("select application_name from pg_stat_activity where wait_event_type = 'Lock' and application_name in (?, ?)", $names);
                if (count($blocked) === count($names)) {
                    break;
                }
                foreach ($processes as $process) {
                    if (! $process->isRunning()) {
                        $this->fail('Worker exited before acquiring the transaction barrier: '.$process->getOutput().' '.$process->getErrorOutput());
                    }
                }
                usleep(25_000);
            } while (hrtime(true) < $deadline);
            $this->assertCount(count($names), $blocked, 'Both HTTP requests must hold independent connections waiting on PostgreSQL locks.');
        } finally {
            $connection->rollBack();
        }

        return array_map(function (Process $process): array {
            $this->assertSame(0, $process->wait(), $process->getErrorOutput());

            return json_decode($process->getOutput(), true, flags: JSON_THROW_ON_ERROR);
        }, $processes);
    }
}
