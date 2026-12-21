<?php

namespace Tests\Database;

use App\Models\Cart;
use App\Models\Invoices;
use App\Models\OrderNotification;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\SaleOrders;
use App\Models\Specification;
use App\Models\Store;
use App\Models\User;
use Closure;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Database\Connection;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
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

    public function test_checkout_waits_for_the_address_writer_then_rejects_the_stale_review(): void
    {
        $this->auditSeedCurrency();
        [$variant, $inventory] = $this->auditVariant(stock: 3);
        $buyer = $this->auditUser();
        $this->auditCart($buyer, $variant, 2);
        $checkout = $this->checkoutCall($buyer);
        $id = $checkout['payload']['address_id'];
        $quote = $this->asUser($buyer)->getJson('/api/checkout/quote?'.http_build_query($checkout['payload']))->assertOk();
        $checkout['payload']['expected_address_token'] = $quote->json('address_token');
        $edit = $this->callFor($buyer, 'PUT', '/api/addressuser/'.$id, ['city' => 'Concurrent edit']);
        [$updated, $rejected] = $this->coordinateRace(
            fn (Connection $connection) => $this->assertNotNull($connection->table('addresses')->where('id', $id)->lockForUpdate()->first()),
            [$edit, $checkout],
            ordered: true,
        );

        $this->assertSame(200, $updated['status']);
        $this->assertSame(422, $rejected['status']);
        $this->assertArrayHasKey('expected_address_token', $rejected['json']['errors']);
        $this->assertDatabaseHas('addresses', ['id' => $id, 'city' => 'Concurrent edit']);
        $this->assertDatabaseCount('sale_orders', 0);
        $this->assertDatabaseCount('payments', 0);
        $this->assertDatabaseCount('invoices', 0);
        $this->assertDatabaseHas('cart_items', ['product_variant_id' => $variant->id, 'quantity' => 2]);
        $this->assertSame(3, $inventory->fresh()->quantity);
    }

    public static function catalogWriters(): array
    {
        return [['product_variants'], ['variant_specifications'], ['products']];
    }

    #[DataProvider('catalogWriters')]
    public function test_checkout_waits_for_catalog_writer_and_rejects_the_changed_identity(string $table): void
    {
        $this->auditSeedCurrency();
        [$variant, $inventory, $product] = $this->auditVariant(stock: 3);
        $option = $variant->VariantSpecifications()->create([
            'specification_id' => Specification::create(['name' => 'Color'])->id, 'value' => 'Blue',
        ]);
        $buyer = $this->auditUser();
        $this->auditCart($buyer, $variant, 2);
        $checkout = $this->checkoutCall($buyer);
        $quote = $this->asUser($buyer)->getJson('/api/checkout/quote?'.http_build_query($checkout['payload']))->assertOk();
        $checkout['payload']['expected_cart_token'] = $quote->json('cart_token');
        $staff = $this->auditAdmin(['update variantProducts', 'update variantspecification', 'update products']);
        [$id, $route, $change] = match ($table) {
            'product_variants' => [$variant->id, 'updateVariant', ['sku' => 'NEW-SKU']],
            'variant_specifications' => [$option->id, 'Adminvariantspecification', ['value' => 'Red']],
            'products' => [$product->id, 'Product', ['name' => 'Renamed']],
        };
        [$updated, $rejected] = $this->coordinateRace(
            fn (Connection $db) => $this->assertNotNull($db->table($table)->where('id', $id)->lockForUpdate()->first()),
            [$this->callFor($staff, 'PUT', "/api/{$route}/{$id}", $change), $checkout],
            ordered: true,
        );

        $this->assertSame(200, $updated['status']);
        $this->assertDatabaseHas($table, ['id' => $id] + $change);
        $this->assertSame(422, $rejected['status']);
        $this->assertArrayHasKey('expected_cart_token', $rejected['json']['errors']);
        $this->assertDatabaseCount('sale_orders', 0);
        $this->assertDatabaseCount('payments', 0);
        $this->assertDatabaseCount('invoices', 0);
        $this->assertSame(0, OrderNotification::count());
        $this->assertDatabaseHas('cart_items', ['product_variant_id' => $variant->id, 'quantity' => 2]);
        $this->assertSame(3, $inventory->fresh()->quantity);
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

    public static function cartMutations(): iterable
    {
        foreach (['same', 'different', 'quantity', 'zero', 'remove', 'clear'] as $mutation) {
            yield "checkout before {$mutation}" => [$mutation, true];
            yield "{$mutation} before checkout" => [$mutation, false];
        }
    }

    #[DataProvider('cartMutations')]
    public function test_cart_mutations_and_checkout_are_serialized(string $mutation, bool $checkoutFirst): void
    {
        $this->auditSeedCurrency();
        $buyer = $this->auditUser();
        [$first, $stockFirst] = $this->auditVariant(stock: 10, price: 50);
        [$second, $stockSecond] = $this->auditVariant(stock: 10, price: 65);
        $cart = $this->auditCart($buyer, $first, 2);
        $item = $cart->cartitems()->sole();

        $change = match ($mutation) {
            'same' => $this->callFor($buyer, 'POST', '/api/Cartuser', ['product_variant_id' => $first->id, 'quantity' => 2]),
            'different' => $this->callFor($buyer, 'POST', '/api/Cartuser', ['product_variant_id' => $second->id, 'quantity' => 1]),
            'quantity' => $this->callFor($buyer, 'PUT', "/api/Cartuser/{$item->id}", ['quantity' => 3]),
            'zero' => $this->callFor($buyer, 'PUT', "/api/Cartuser/{$item->id}", ['quantity' => '0']),
            'remove' => $this->callFor($buyer, 'DELETE', "/api/Cartuser/{$first->id}"),
            'clear' => $this->callFor($buyer, 'DELETE', '/api/Cartuser'),
        };
        $checkout = $this->checkoutCall($buyer);
        if ($mutation === 'different') {
            PaymentMethod::where('code', PaymentMethod::SHAM_CASH)->sole()
                ->forceFill(['is_active' => true, 'qr_path' => 'race-fixture.png'])->save();
            $checkout['uri'] = '/api/sham-cash/checkout';
            $checkout['headers'] = ['HTTP_X_CURRENCY' => 'USD'];
        }

        $removed = in_array($mutation, ['zero', 'remove', 'clear'], true);
        $hasOrder = $checkoutFirst || ! $removed;
        $firstQuantity = $checkoutFirst ? 2 : match ($mutation) {
            'same' => 4,
            'different' => 2,
            'quantity' => 3,
            default => 0,
        };
        $secondQuantity = ! $checkoutFirst && $mutation === 'different' ? 1 : 0;
        $total = 50 * $firstQuantity + 65 * $secondQuantity + 10;
        $checkout['payload'] += ['expected_total' => (string) $total, 'expected_currency' => 'USD'];
        $responses = $this->coordinateRace(
            fn (Connection $connection) => $this->assertNotNull($connection->table('carts')->where('id', $cart->id)->lockForUpdate()->first()),
            $checkoutFirst ? [$checkout, $change] : [$change, $checkout],
            ordered: true,
        );
        [$ordered, $changed] = $checkoutFirst ? $responses : array_reverse($responses);
        $changeStatus = match ($mutation) {
            'same' => $checkoutFirst ? 201 : 200,
            'different' => 201,
            'quantity', 'zero', 'remove' => $checkoutFirst ? 404 : 200,
            'clear' => 200,
        };
        $this->assertSame($changeStatus, $changed['status'], json_encode($changed));
        $this->assertSame($hasOrder ? 200 : 422, $ordered['status'], json_encode($ordered));
        $this->assertSame(10 - $firstQuantity, $stockFirst->fresh()->quantity);
        $this->assertSame(10 - $secondQuantity, $stockSecond->fresh()->quantity);
        $this->assertDatabaseCount('sale_orders', (int) $hasOrder);
        $this->assertDatabaseCount('payments', (int) $hasOrder);
        $this->assertDatabaseEmpty('invoices');
        if ($hasOrder) {
            $order = SaleOrders::findOrFail($ordered['json']['order']['id']);
            $expected = [$first->id => $firstQuantity];
            if ($secondQuantity) {
                $expected[$second->id] = $secondQuantity;
            }
            $this->assertSame($expected, $order->sale_order_items()->orderBy('product_variant_id')->pluck('quantity', 'product_variant_id')->all());
            $this->assertSame($total.'.0000', $order->payableAmount());
            $this->assertSame('pending', $order->payment->status);
        }
        $remaining = match (true) {
            $checkoutFirst && $mutation === 'same' => [$first->id => 2],
            $checkoutFirst && $mutation === 'different' => [$second->id => 1],
            default => [],
        };
        $this->assertSame($remaining, $cart->cartitems()->pluck('quantity', 'product_variant_id')->all());
    }

    public function test_add_waits_for_price_writer_and_rolls_back_the_stale_addition(): void
    {
        $this->auditSeedCurrency();
        [$variant, $stock] = $this->auditVariant(stock: 20);
        $buyer = $this->auditUser();
        $staff = $this->auditAdmin(['update variantProducts']);
        $add = $this->callFor($buyer, 'POST', '/api/Cartuser', [
            'product_variant_id' => $variant->id, 'quantity' => 13,
            'expected_currency' => 'USD', 'expected_unit_price' => '50.00',
        ]);
        [$updated, $rejected] = $this->coordinateRace(
            fn (Connection $db) => $this->assertNotNull($db->table('product_variants')->where('id', $variant->id)->lockForUpdate()->first()),
            [$this->callFor($staff, 'PUT', "/api/updateVariant/{$variant->id}", ['price' => '55.00']), $add],
            ordered: true,
        );
        $this->assertSame(200, $updated['status']);
        $this->assertSame(422, $rejected['status']);
        $this->assertArrayHasKey('expected_unit_price', $rejected['json']['errors']);
        $this->assertDatabaseEmpty('cart_items');
        $this->assertDatabaseEmpty('carts');
        $this->assertSame(20, $stock->fresh()->quantity);
    }

    public function test_concurrent_replay_of_the_same_cart_quantity_only_adds_once(): void
    {
        $this->auditSeedCurrency();
        [$variant, $inventory] = $this->auditVariant(stock: 20);
        $call = $this->callFor($this->auditUser(), 'POST', '/api/Cartuser', [
            'product_variant_id' => $variant->id, 'quantity' => 9, 'expected_cart_quantity' => 0,
            'expected_currency' => 'USD', 'expected_unit_price' => '50.00',
        ]);
        $this->assertStatuses([201, 422], $this->race('inventories', [$inventory->id], $call, $call));
        $this->assertSame(9, Cart::sole()->cartitems()->sole()->quantity);
    }

    public function test_concurrent_first_add_creates_one_cart_and_preserves_both_additions(): void
    {
        $buyer = $this->auditUser();
        [$variant, $inventory] = $this->auditVariant();
        $call = $this->callFor($buyer, 'POST', '/api/Cartuser', ['product_variant_id' => $variant->id, 'quantity' => 2]);
        $this->assertDatabaseEmpty('carts');

        $this->assertStatuses([201, 200], $this->race('inventories', [$inventory->id], $call, $call));
        $cart = Cart::where('user_id', $buyer->id)->sole();
        $this->assertSame(4, $cart->cartitems()->sole()->quantity);
        $this->assertSame(10, $inventory->fresh()->quantity);
    }

    public function test_concurrent_account_creates_map_database_identity_conflicts_to_validation_errors(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $owner = User::factory()->create()->assignRole('super_admin');
        $identity = [
            'f_name' => 'Race', 'l_name' => 'Test', 'email' => 'race-identity@example.test',
            'phone' => '+963944567890', 'password' => 'password', 'password_confirmation' => 'password',
        ];
        $register = ['method' => 'POST', 'uri' => '/api/reg', 'payload' => $identity];
        $admin = $this->callFor($owner, 'POST', '/api/userAdmin', [...$identity, 'email' => ' RACE-IDENTITY@EXAMPLE.TEST ', 'phone' => '0944 567 890']);
        $barrier = fn () => DB::table('users')->insert([
            ...collect($identity)->except('password_confirmation')->all(), 'password' => 'uncommitted',
        ]);
        $responses = $this->coordinateRace($barrier, [$register, $admin]);
        $this->assertStatuses([201, 422], $responses);
        $rejected = collect($responses)->firstWhere('status', 422);
        $this->assertNotEmpty(array_intersect(['email', 'phone'], array_keys($rejected['json']['errors'])));
        $this->assertSame('+963944567890', User::where('email', $identity['email'])->sole()->phone);

        $register['payload']['email'] = 'race-other@example.test';
        $admin['payload']['email'] = 'race-other-admin@example.test';
        $register['payload']['phone'] = '+963944123456';
        $admin['payload']['phone'] = '0944 123 456';
        $responses = $this->coordinateRace(fn () => DB::table('users')->insert([
            'f_name' => 'Race', 'l_name' => 'Test', 'password' => 'uncommitted',
            'email' => 'placeholder@example.test', 'phone' => '+963944123456',
        ]), [$register, $admin]);
        $this->assertStatuses([201, 422], $responses);
        $this->assertArrayHasKey('phone', collect($responses)->firstWhere('status', 422)['json']['errors']);
        User::where('phone', '+963944123456')->sole();
    }

    public static function loginOrders(): iterable
    {
        yield 'login queued first' => [true];
        yield 'account change queued first' => [false];
    }

    #[DataProvider('loginOrders')]
    public function test_old_password_cannot_leave_a_usable_token_after_concurrent_password_change(bool $loginFirst): void
    {
        $user = $this->auditUser();
        $login = ['method' => 'POST', 'uri' => '/api/login', 'payload' => ['email' => $user->email, 'password' => 'password123']];
        $update = $this->callFor($user, 'PUT', '/api/userme', [
            'current_password' => 'password123', 'password' => 'changed-password', 'password_confirmation' => 'changed-password',
        ]);
        $responses = $this->coordinateRace(
            fn (Connection $connection) => $this->assertNotNull($connection->table('users')->where('id', $user->id)->lockForUpdate()->first()),
            $loginFirst ? [$login, $update] : [$update, $login],
            ordered: true,
        );
        [$loggedIn, $updated] = $loginFirst ? $responses : array_reverse($responses);
        $this->assertSame(200, $updated['status'], json_encode($updated));
        $this->assertSame($loginFirst ? 200 : 401, $loggedIn['status']);
        $this->assertTrue(Hash::check('changed-password', $user->fresh()->password));
        $this->assertSame(0, $user->tokens()->count());
        if ($loginFirst) {
            $this->withToken($loggedIn['json']['Token'])->getJson('/api/userme')->assertUnauthorized();
        }
    }

    #[DataProvider('loginOrders')]
    public function test_workspace_change_serializes_with_concurrent_token_issuance(bool $loginFirst): void
    {
        $this->seed(RolePermissionSeeder::class);
        $store = Store::where('slug', Store::DEFAULT_SLUG)->firstOrFail();
        $actor = User::factory()->create()->assignRole('super_admin');
        $user = User::factory()->create()->assignRole('user');
        $login = ['method' => 'POST', 'uri' => '/api/login', 'payload' => ['email' => $user->email, 'password' => 'password', 'audience' => 'workspace']];
        $assign = $this->callFor($actor, 'PUT', "/api/admin/stores/{$store->id}/manager", ['user_id' => $user->id]);
        $responses = $this->coordinateRace(
            fn (Connection $connection) => $this->assertNotNull($connection->table('users')->where('id', $user->id)->lockForUpdate()->first()),
            $loginFirst ? [$login, $assign] : [$assign, $login],
            ordered: true,
        );
        [$loggedIn, $assigned] = $loginFirst ? $responses : array_reverse($responses);
        $this->assertSame(200, $assigned['status'], json_encode($assigned));
        $this->assertSame(200, $loggedIn['status'], json_encode($loggedIn));
        $this->assertSame($loginFirst ? 'shop' : 'manager', $loggedIn['json']['workspace']);
        $this->assertSame($loginFirst ? 0 : 1, $user->tokens()->count());
        $response = $this->withToken($loggedIn['json']['Token'])->getJson('/api/admin/manager-session');
        if ($loginFirst) {
            $response->assertUnauthorized();
        } else {
            $response->assertOk()->assertJsonPath('store.id', $store->id);
        }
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

    public static function referenceEdits(): array
    {
        return ['first submissions' => [null], 'corrections' => ['ORIGINAL']];
    }

    #[DataProvider('referenceEdits')]
    public function test_only_one_guarded_sham_cash_submission_wins(?string $previous): void
    {
        $this->seed(RolePermissionSeeder::class);
        $this->auditUser()->assignRole('super_admin');
        $buyer = $this->auditUser();
        $order = $this->auditShamCashOrder($buyer, $previous);
        $submit = fn (string $reference) => $this->callFor($buyer, 'POST', "/api/my-orders/{$order->id}/sham-cash/reference", [
            'transfer_reference' => $reference, 'expected_transfer_reference' => $previous,
        ]);
        $responses = $this->race('sale_orders', [$order->id], $submit('TAB-A'), $submit('TAB-B'));

        $this->assertStatuses([200, 409], $responses);
        $winner = $responses[0]['status'] === 200 ? 'TAB-A' : 'TAB-B';
        $payment = $order->payment->fresh();
        $this->assertSame($winner, $payment->transfer_reference);
        $this->assertSame('awaiting_verification', $payment->shamCashStatus());
        $this->assertSame('pending', $order->fresh()->status);
        $this->assertSame(1, OrderNotification::where('type', 'transfer_submitted')->count());
        $this->assertSame(1, OrderNotification::where('type', 'transfer_to_review')->count());
        $this->assertDatabaseEmpty('invoices');
    }

    public static function referenceConfirmationOrder(): array
    {
        return ['staff first' => [true], 'customer first' => [false]];
    }

    #[DataProvider('referenceConfirmationOrder')]
    public function test_sham_cash_correction_and_staff_confirmation_are_serialized(bool $staffFirst): void
    {
        $buyer = $this->auditUser();
        $order = $this->auditShamCashOrder($buyer, 'CURRENT');
        $edit = $this->callFor($buyer, 'POST', "/api/my-orders/{$order->id}/sham-cash/reference", [
            'transfer_reference' => 'CORRECTED', 'expected_transfer_reference' => 'CURRENT',
        ]);
        $confirm = $this->callFor($this->auditAdmin(['confirm payment']), 'PATCH', "/api/payments/{$order->payment->id}/confirm", [
            'transfer_reference' => 'CURRENT', 'amount' => '110.00', 'currency_code' => 'USD',
        ]);
        [$winner, $rejected] = $this->coordinateRace(
            fn (Connection $db) => $this->assertNotNull($db->table('sale_orders')->where('id', $order->id)->lockForUpdate()->first()),
            $staffFirst ? [$confirm, $edit] : [$edit, $confirm],
            ordered: true,
        );

        $this->assertSame(200, $winner['status']);
        $this->assertSame($staffFirst ? 409 : 422, $rejected['status']);
        $payment = $order->payment->fresh();
        $this->assertSame($staffFirst ? 'CURRENT' : 'CORRECTED', $payment->transfer_reference);
        $this->assertSame($staffFirst ? 'paid' : 'pending', $payment->status);
        $this->assertSame($payment->status, $order->fresh()->status);
        $this->assertSame($staffFirst ? 1 : 0, $payment->shamCashReviews()->count());
        $this->assertSame($staffFirst ? 1 : 0, OrderNotification::where('type', 'payment_confirmed')->count());
        $this->assertSame($staffFirst ? 0 : 1, OrderNotification::where('type', 'transfer_submitted')->count());
        $this->assertDatabaseCount('invoices', $staffFirst ? 1 : 0);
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
        return ['token' => $actor->createToken('postgres-race', ['*'], now()->addHour())->plainTextToken, 'method' => $method, 'uri' => $uri, 'payload' => $payload];
    }

    private function assertStatuses(array $expected, array $responses): void
    {
        $this->assertEqualsCanonicalizing($expected, array_column($responses, 'status'), json_encode($responses, JSON_THROW_ON_ERROR));
    }

    private function race(string $table, array $rows, array ...$calls): array
    {
        return $this->coordinateRace(
            fn (Connection $connection) => $this->assertCount(count($rows), $connection->table($table)->whereIn('id', $rows)->orderBy('id')->lockForUpdate()->get()),
            $calls,
        );
    }

    private function coordinateRace(Closure $barrier, array $calls, bool $ordered = false): array
    {
        $connection = DB::connection();
        $connection->beginTransaction();
        $processes = [];
        $names = [];
        try {
            $barrier($connection);
            foreach ($calls as $call) {
                $name = 'phase02-race-'.bin2hex(random_bytes(8));
                $names[] = $name;
                $process = new Process([PHP_BINARY, base_path('tests/Support/postgres-http-worker.php')], base_path(), [
                    'APP_ENV' => 'testing', 'APP_KEY' => 'base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=',
                    'DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => ':memory:', 'DB_URL' => '',
                ], json_encode($call + ['name' => $name], JSON_THROW_ON_ERROR), 40);
                $processes[] = $process;
                $process->start();
                if ($ordered) {
                    $this->waitForBlockedWorkers($connection, $names, $processes);
                }
            }
            if (! $ordered) {
                $this->waitForBlockedWorkers($connection, $names, $processes);
            }
        } finally {
            $connection->rollBack();
        }

        return array_map(function (Process $process): array {
            $this->assertSame(0, $process->wait(), $process->getErrorOutput());

            return json_decode($process->getOutput(), true, flags: JSON_THROW_ON_ERROR);
        }, $processes);
    }

    private function waitForBlockedWorkers(Connection $connection, array $names, array $processes): void
    {
        $deadline = hrtime(true) + 12_000_000_000;
        do {
            $connection->selectOne('select pg_stat_clear_snapshot()');
            $blocked = $connection->table('pg_stat_activity')->whereIn('application_name', $names)->where('wait_event_type', 'Lock')->get();
            if (count($blocked) === count($names)) {
                return;
            }
            foreach ($processes as $process) {
                if (! $process->isRunning()) {
                    $this->fail('Worker exited before reaching the transaction barrier: '.$process->getOutput().' '.$process->getErrorOutput());
                }
            }
            usleep(25_000);
        } while (hrtime(true) < $deadline);
        $this->assertCount(count($names), $blocked, 'Each HTTP request must hold an independent connection waiting on a PostgreSQL lock.');
    }
}
