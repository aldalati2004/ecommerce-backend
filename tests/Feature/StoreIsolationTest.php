<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\inventory;
use App\Models\Payment;
use App\Models\Product;
use App\Models\productVariant;
use App\Models\ShippingMethods;
use App\Models\Store;
use App\Models\User;
use App\Support\BranchStaff;
use Database\Seeders\CurrencySeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class StoreIsolationTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): User
    {
        $this->seed([RolePermissionSeeder::class, CurrencySeeder::class]);
        $owner = User::factory()->create();
        $this->artisan('stores:set-owner', ['email' => $owner->email])->assertSuccessful();
        Sanctum::actingAs($owner);

        return $owner;
    }

    private function createStore(string $slug): array
    {
        $id = $this->postJson('/api/admin/stores', ['name' => ucfirst($slug), 'slug' => $slug])
            ->assertCreated()->json('id');
        $manager = User::factory()->create();
        $this->putJson("/api/admin/stores/{$id}/manager", ['user_id' => $manager->id])
            ->assertOk()->assertJsonPath('manager_id', $manager->id);

        return [Store::findOrFail($id), $manager->refresh()];
    }

    public function test_owner_bootstrap_works_before_roles_are_seeded_and_cannot_add_a_second_owner(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        $this->artisan('stores:set-owner', ['email' => $owner->email])->assertSuccessful();
        $this->assertTrue($owner->fresh()->hasRole('super_admin'));
        $this->artisan('stores:set-owner', ['email' => $other->email])->assertFailed();
        $this->assertFalse($other->fresh()->hasRole('super_admin'));
    }

    public function test_only_the_owner_assigns_and_removes_managers_and_cashiers(): void
    {
        $owner = $this->owner();
        [$first, $manager] = $this->createStore('first');
        [$second] = $this->createStore('second');
        $staffId = $this->postJson('/api/userAdmin', [
            'f_name' => 'Branch', 'l_name' => 'Cashier', 'email' => 'cashier@example.test',
            'password' => 'TestLocal987!', 'password_confirmation' => 'TestLocal987!',
        ])->assertCreated()->json('id');
        $staff = User::findOrFail($staffId);
        $firstMain = $first->branches()->where('slug', 'main')->firstOrFail();
        $secondMain = $second->branches()->where('slug', 'main')->firstOrFail();
        $assignment = ['branch_id' => $firstMain->id];

        $this->getJson('/api/admin/stores')->assertJsonCount(3);
        $this->putJson("/api/admin/stores/{$second->id}/manager", ['user_id' => $manager->id])->assertUnprocessable();
        $this->putJson("/api/admin/stores/{$first->id}/manager", ['user_id' => $owner->id])->assertUnprocessable();

        Sanctum::actingAs($manager);
        $this->getJson('/api/admin/stores')->assertJsonCount(1)->assertJsonPath('0.id', $first->id);
        $this->getJson('/api/userAdmin')->assertForbidden();
        $this->getJson("/api/admin/stores/{$second->id}/staff")->assertForbidden();
        $this->postJson('/api/admin/stores', ['name' => 'No', 'slug' => 'no'])->assertForbidden();
        $staffUrl = "/api/admin/stores/{$first->id}/staff/{$staff->id}";
        $this->putJson($staffUrl, $assignment)->assertForbidden();

        Sanctum::actingAs($owner);
        $this->putJson($staffUrl, ['branch_id' => $secondMain->id])->assertUnprocessable()->assertJsonValidationErrors('branch_id');
        $this->putJson($staffUrl, $assignment + ['permissions' => ['manage currencies']])->assertUnprocessable();
        $this->putJson($staffUrl, $assignment)->assertOk()
            ->assertJsonPath('store_id', $first->id)
            ->assertJsonPath('branch_id', $firstMain->id)
            ->assertJsonPath('permissions', ['view invoices', 'view payment', 'confirm payment']);
        Sanctum::actingAs($manager);
        $this->getJson("/api/admin/stores/{$first->id}/staff")->assertOk()->assertJsonPath('staff.0.id', $staff->id);
        $this->deleteJson($staffUrl)->assertForbidden();

        $staff->givePermissionTo(Permission::findByName('view products', 'web'));
        Sanctum::actingAs($staff->refresh());
        $this->getJson('/api/Product')->assertForbidden();
        $this->getJson('/api/Product', ['X-Store' => 'second'])->assertForbidden();
        $this->getJson('/api/payments')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/Admininvoices')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/admin/stores')->assertForbidden();
        $this->getJson("/api/admin/stores/{$first->id}/staff")->assertForbidden();
        $this->postJson('/api/saleOrder')->assertForbidden();
        $this->postJson('/api/admin/payment-sandbox/visa', ['scenario' => 'success'])->assertForbidden();

        Sanctum::actingAs($owner);
        $replacement = User::factory()->create();
        $this->putJson("/api/admin/stores/{$first->id}/manager", ['user_id' => $replacement->id])
            ->assertOk()->assertJsonPath('manager_id', $replacement->id);
        $this->assertTrue($manager->fresh()->hasRole('user'));
        $this->assertNull($manager->fresh()->store_id);

        $this->deleteJson($staffUrl)->assertNoContent();
        Sanctum::actingAs($staff->refresh());
        $this->getJson('/api/Product', ['X-Store' => 'first'])->assertForbidden();
    }

    public function test_store_managers_assign_branch_roles_without_granting_store_privileges(): void
    {
        $this->owner();
        [$store, $manager] = $this->createStore('main-store');
        [$other] = $this->createStore('other-store');
        Sanctum::actingAs($manager);

        $branch = $this->postJson("/api/admin/stores/{$store->id}/branches", ['name' => 'RA', 'slug' => 'ra'])
            ->assertCreated()->json('id');
        $this->postJson("/api/admin/stores/{$other->id}/branches", ['name' => 'No', 'slug' => 'no'])->assertForbidden();
        $endpoint = "/api/admin/stores/{$store->id}/staff";
        $employee = ['f_name' => 'Test', 'l_name' => 'Employee', 'branch_id' => $branch,
            'password' => 'Test-employee-123', 'password_confirmation' => 'Test-employee-123'];
        $lead = $this->postJson($endpoint, $employee + ['role' => BranchStaff::MANAGER, 'email' => 'lead@example.test'])
            ->assertCreated()->assertJsonPath('role', BranchStaff::MANAGER)->json('id');
        $accountant = $this->postJson($endpoint, $employee + ['role' => BranchStaff::ACCOUNTANT, 'email' => 'ledger@example.test'])
            ->assertCreated()->assertJsonPath('role', BranchStaff::ACCOUNTANT)->json('id');
        $this->postJson($endpoint, $employee + ['role' => BranchStaff::MANAGER, 'email' => 'duplicate@example.test'])
            ->assertUnprocessable()->assertJsonValidationErrors('role');
        $this->assertDatabaseMissing('users', ['email' => 'duplicate@example.test']);
        $this->putJson("$endpoint/$accountant", ['branch_id' => $branch, 'role' => 'super_admin'])
            ->assertUnprocessable()->assertJsonValidationErrors('role');
        $this->putJson("$endpoint/{$manager->id}", ['branch_id' => $branch, 'role' => BranchStaff::ACCOUNTANT])
            ->assertForbidden();
        $cashier = $this->postJson($endpoint, $employee + ['role' => BranchStaff::CASHIER, 'email' => 'cashier-ra@example.test'])
            ->assertCreated()->json('id');
        $this->postJson($endpoint, $employee + ['role' => BranchStaff::CASHIER, 'email' => 'cashier-two@example.test'])
            ->assertCreated();
        $this->putJson("$endpoint/$cashier", [
            'branch_id' => $store->branches()->where('slug', 'main')->value('id'), 'role' => BranchStaff::ACCOUNTANT,
        ])->assertOk()->assertJsonPath('role', BranchStaff::ACCOUNTANT);

        Sanctum::actingAs(User::findOrFail($lead));
        $this->getJson('/api/saleOrder')->assertOk();
        $this->getJson('/api/saleOrder', ['X-Branch' => 'main'])->assertForbidden();
        $this->getJson('/api/saleOrder', ['X-Store' => 'other-store'])->assertForbidden();
        $this->getJson('/api/Admininventory')->assertForbidden();
        $this->postJson($endpoint, $employee + ['role' => BranchStaff::CASHIER, 'email' => 'no@example.test'])->assertForbidden();

        Sanctum::actingAs(User::findOrFail($accountant));
        $this->getJson('/api/Admininvoices')->assertOk();
        $this->getJson('/api/payments')->assertOk();
        $this->patchJson('/api/payments/1/confirm')->assertForbidden();
        $this->getJson('/api/saleOrder')->assertForbidden();
        $this->getJson('/api/payments', ['X-Branch' => 'main'])->assertForbidden();
    }

    public function test_reviewed_cart_token_is_not_interchangeable_between_stores_or_branches(): void
    {
        $this->owner();
        [$first] = $this->createStore('first');
        [$second] = $this->createStore('second');
        [, $variant, $shipping] = $this->catalog($first);
        [, $otherVariant, $otherShipping] = $this->catalog($second);
        $branch = $first->branches()->create(['name' => 'West', 'slug' => 'west']);
        (new inventory(['product_variant_id' => $variant->id, 'quantity' => 20]))
            ->forceFill(['store_id' => $first->id, 'branch_id' => $branch->id])->save();
        $customer = User::factory()->create();
        $address = $customer->address()->create([
            'address_line' => 'Test street', 'city' => 'City', 'country' => 'Country', 'postal_code' => '0000',
        ]);
        Sanctum::actingAs($customer);
        $original = null;
        foreach ([['first', 'main', $variant, $shipping], ['first', 'west', $variant, $shipping],
            ['second', 'main', $otherVariant, $otherShipping]] as [$store, $location, $sku, $method]) {
            $headers = ['X-Store' => $store, 'X-Branch' => $location];
            $this->postJson('/api/Cartuser', ['product_variant_id' => $sku->id, 'quantity' => 1], $headers)->assertCreated();
            $payload = ['address_id' => $address->id, 'shipping_method_id' => $method->id];
            $token = $this->getJson('/api/checkout/quote?'.http_build_query($payload), $headers)->assertOk()->json('cart_token');
            $this->assertIsString($token);
            if ($original === null) {
                $original = $token;
                continue;
            }
            $this->assertNotSame($original, $token);
            $this->postJson('/api/saleOrder', $payload + ['expected_cart_token' => $original], $headers)
                ->assertUnprocessable()->assertJsonValidationErrors('expected_cart_token');
        }
        $this->assertDatabaseCount('cart_items', 3);
        $this->assertDatabaseCount('sale_orders', 0);
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_cart_checkout_and_payment_access_stay_in_the_selected_store(): void
    {
        $owner = $this->owner();
        [$first, $manager] = $this->createStore('first');
        [$second] = $this->createStore('second');
        [$firstProduct, $firstVariant, $firstShipping] = $this->catalog($first);
        [$secondProduct, $secondVariant, $secondShipping] = $this->catalog($second);

        $customer = User::factory()->create();
        $address = $customer->address()->create([
            'address_line' => 'Test street', 'city' => 'City', 'country' => 'Country', 'postal_code' => '0000',
        ]);
        Sanctum::actingAs($customer);
        $this->getJson('/api/productsPublic', ['X-Store' => 'first'])->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $firstProduct->id);
        $this->getJson('/api/productsPublic', ['X-Store' => 'second'])->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $secondProduct->id);
        $this->postJson('/api/Cartuser', ['product_variant_id' => $secondVariant->id, 'quantity' => 1], ['X-Store' => 'first'])->assertUnprocessable();
        $this->postJson('/api/Cartuser', ['product_variant_id' => $firstVariant->id, 'quantity' => 1], ['X-Store' => 'first'])->assertCreated();
        $this->postJson('/api/Cartuser', ['product_variant_id' => $secondVariant->id, 'quantity' => 1], ['X-Store' => 'second'])->assertCreated();
        $this->postJson('/api/saleOrder', [
            'address_id' => $address->id, 'shipping_method_id' => $secondShipping->id,
        ], ['X-Store' => 'first'])->assertUnprocessable();

        $firstOrder = $this->postJson('/api/saleOrder', [
            'address_id' => $address->id, 'shipping_method_id' => $firstShipping->id,
        ], ['X-Store' => 'first'])->assertOk()->json('order.id');
        $secondOrder = $this->postJson('/api/saleOrder', [
            'address_id' => $address->id, 'shipping_method_id' => $secondShipping->id,
        ], ['X-Store' => 'second'])->assertOk()->json('order.id');
        $this->getJson("/api/my-orders/{$secondOrder}", ['X-Store' => 'first'])->assertNotFound();

        Sanctum::actingAs($manager);
        $this->getJson('/api/payments')->assertJsonCount(1, 'data')->assertJsonPath('data.0.sale_order_id', $firstOrder);
        $this->getJson("/api/saleOrder/{$secondOrder}")->assertNotFound();
        $this->getJson('/api/payments', ['X-Store' => 'second'])->assertForbidden();
        $this->postJson('/api/Product', [
            'name' => 'Cross-store product',
            'brand_id' => $secondProduct->brand_id,
            'category_id' => $firstProduct->category_id,
        ])->assertUnprocessable()->assertJsonValidationErrors('brand_id');

        Sanctum::actingAs($owner);
        $this->getJson('/api/payments', ['X-Store' => 'second'])->assertJsonCount(1, 'data')->assertJsonPath('data.0.sale_order_id', $secondOrder);
        $this->assertDatabaseHas('sale_orders', ['id' => $secondOrder, 'store_id' => $second->id]);
    }

    public function test_store_managers_update_only_their_own_receiving_qr_and_exchange_rate(): void
    {
        Storage::fake('local');
        $this->owner();
        [$first, $manager] = $this->createStore('first');
        [$second] = $this->createStore('second');
        $firstSyp = $first->currencies()->where('code', 'SYP')->firstOrFail();
        $secondSyp = $second->currencies()->where('code', 'SYP')->firstOrFail();
        $secondRate = $secondSyp->rate;

        Sanctum::actingAs($manager);
        $this->getJson('/api/sham-cash/currencies')->assertOk();
        $this->putJson("/api/Admincurrencies/{$secondSyp->id}", ['rate' => '8000'])->assertNotFound();
        $this->putJson("/api/Admincurrencies/{$firstSyp->id}", ['rate' => '9000'])->assertOk();
        $this->assertEquals(9000, $this->getJson('/api/sham-cash/currencies')->assertOk()->json('data.1.rate'));
        $this->assertSame($secondRate, $secondSyp->fresh()->rate);
        $this->post('/api/admin/payment-methods/sham-cash/qr', [
            'qr_image' => UploadedFile::fake()->image('first.png'),
        ])->assertOk();
        $this->assertNotNull($first->paymentMethods()->where('code', 'sham_cash')->firstOrFail()->qr_path);
        $this->assertNull($second->paymentMethods()->where('code', 'sham_cash')->firstOrFail()->qr_path);
    }

    public function test_owner_and_manager_can_manage_their_authorized_branches(): void
    {
        $owner = $this->owner();
        [$store, $manager] = $this->createStore('first');
        [$other] = $this->createStore('second');
        $branch = $this->postJson("/api/admin/stores/{$store->id}/branches", ['name' => 'East', 'slug' => 'east'])
            ->assertCreated()->json('id');
        $this->putJson("/api/admin/stores/{$other->id}", ['name' => 'Second Updated'])->assertOk();

        Sanctum::actingAs($manager);
        $this->putJson("/api/admin/stores/{$store->id}", ['name' => 'First Updated'])
            ->assertOk()->assertJsonPath('name', 'First Updated');
        $this->putJson("/api/admin/stores/{$other->id}", ['name' => 'Denied'])->assertForbidden();
        $this->putJson("/api/admin/stores/{$store->id}/branches/{$branch}", ['name' => 'East Updated'])->assertOk();
        $foreignBranch = $other->branches()->value('id');
        $this->putJson("/api/admin/stores/{$store->id}/branches/{$foreignBranch}", ['name' => 'Denied'])->assertNotFound();
        $this->postJson("/api/admin/stores/{$other->id}/branches", ['name' => 'Denied', 'slug' => 'east'])->assertForbidden();
        $this->postJson("/api/admin/stores/{$store->id}/branches", ['name' => 'West', 'slug' => 'west'])->assertCreated();
        $this->postJson("/api/admin/stores/{$store->id}/branches", ['name' => 'Duplicate', 'slug' => 'west'])
            ->assertUnprocessable()->assertJsonValidationErrors('slug');
        $this->getJson("/api/stores/{$store->id}/branches")->assertOk()->assertJsonCount(3)->assertJsonPath('1.name', 'East Updated');

        Sanctum::actingAs($owner);
        $this->getJson('/api/admin/stores')->assertOk()->assertJsonFragment(['id' => $branch, 'name' => 'East Updated']);
    }

    public function test_cashier_collects_cash_and_sham_cash_only_in_the_assigned_branch(): void
    {
        Storage::fake('local');
        $owner = $this->owner();
        [$store, $manager] = $this->createStore('first');
        $branch = $this->postJson("/api/admin/stores/{$store->id}/branches", ['name' => 'East', 'slug' => 'east'])
            ->assertCreated()->json('id');
        $cashier = User::factory()->create();
        $this->putJson("/api/admin/stores/{$store->id}/staff/{$cashier->id}", ['branch_id' => $branch])->assertOk();
        [, $variant, $shipping] = $this->catalog($store);
        $bank = $store->paymentMethods()->create(['name' => 'Bank Transfer', 'is_active' => true]);
        $cash = $store->paymentMethods()->where('code', 'cash')->firstOrFail();
        $east = ['X-Store' => 'first', 'X-Branch' => 'east', 'X-Currency' => 'USD'];
        $main = array_replace($east, ['X-Branch' => 'main']);

        Sanctum::actingAs($manager);
        $this->postJson('/api/Admininventory', ['product_variant_id' => $variant->id, 'quantity' => 7], $east)->assertCreated();
        $this->post('/api/admin/payment-methods/sham-cash/qr', ['qr_image' => UploadedFile::fake()->image('receiving.png')], $east)
            ->assertOk();

        $customer = User::factory()->create();
        $address = $customer->address()->create([
            'address_line' => 'Test street', 'city' => 'City', 'country' => 'Country', 'postal_code' => '0000',
        ]);
        Sanctum::actingAs($customer);
        $this->postJson('/api/Cartuser', ['product_variant_id' => $variant->id, 'quantity' => 1], $main)->assertCreated();
        $this->postJson('/api/Cartuser', ['product_variant_id' => $variant->id, 'quantity' => 2], $east)->assertCreated();
        $checkout = ['address_id' => $address->id, 'shipping_method_id' => $shipping->id];
        $cashOrder = $this->postJson('/api/saleOrder', $checkout + ['payment_method_id' => $cash->id], $east)
            ->assertOk()->assertJsonPath('order.branch_id', $branch)->json('order.id');
        $mainOrder = $this->postJson('/api/saleOrder', $checkout + ['payment_method_id' => $cash->id], $main)
            ->assertOk()->json('order.id');
        $this->postJson('/api/Cartuser', ['product_variant_id' => $variant->id, 'quantity' => 1], $east)->assertCreated();
        $bankOrder = $this->postJson('/api/saleOrder', $checkout + ['payment_method_id' => $bank->id], $east)
            ->assertOk()->json('order.id');
        $this->postJson('/api/Cartuser', ['product_variant_id' => $variant->id, 'quantity' => 1], $east)->assertCreated();
        $sham = $this->postJson('/api/sham-cash/checkout', $checkout, $east)
            ->assertOk()->assertJsonPath('order.branch_id', $branch)->json();
        $shamOrder = $sham['order']['id'];
        $this->get($sham['sham_cash']['qr_image_url'])->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->postJson("/api/my-orders/{$shamOrder}/sham-cash/reference", ['transfer_reference' => 'EAST-001'], $east)
            ->assertOk()->assertJsonPath('verification_status', 'awaiting_verification');
        $this->postJson("/api/my-orders/{$shamOrder}/sham-cash/reference", ['transfer_reference' => 'east-001'], $east)
            ->assertOk();
        $this->getJson("/api/my-orders/{$shamOrder}/sham-cash", $main)->assertNotFound();
        $this->assertDatabaseHas('inventories', ['branch_id' => $branch, 'product_variant_id' => $variant->id, 'quantity' => 3]);
        $this->assertDatabaseHas('inventories', [
            'branch_id' => $store->branches()->where('slug', 'main')->value('id'), 'product_variant_id' => $variant->id, 'quantity' => 19,
        ]);

        $cashPayment = Payment::where('sale_order_id', $cashOrder)->firstOrFail();
        $mainPayment = Payment::where('sale_order_id', $mainOrder)->firstOrFail();
        $bankPayment = Payment::where('sale_order_id', $bankOrder)->firstOrFail();
        $cashUrl = "/api/payments/{$cashPayment->id}/confirm";
        $shamUrl = '/api/payments/'.$sham['sham_cash']['payment_id'].'/confirm';
        $this->assertDatabaseMissing('invoices', ['sale_order_id' => $cashOrder]);
        $this->assertDatabaseMissing('invoices', ['sale_order_id' => $shamOrder]);
        $expectedAmount = DB::getDriverName() === 'pgsql' ? '22.9800' : '22.98';
        $this->assertSame($expectedAmount, (string) $cashPayment->amount);

        Sanctum::actingAs($cashier->fresh());
        $cashierNotice = $this->getJson('/api/notifications', ['X-Locale' => 'ar'])->assertOk()->assertJsonCount(2, 'data')
            ->assertJsonPath('unread_count', 2)->assertJsonPath('data.0.type', 'transfer_to_review')
            ->assertJsonPath('data.0.title', 'حوالة شام كاش بحاجة للتحقق')
            ->assertJsonPath('data.0.payment_id', $sham['sham_cash']['payment_id'])->json('data.0.id');
        $this->patchJson("/api/notifications/{$cashierNotice}/read")->assertNoContent();
        $this->patchJson("/api/notifications/{$cashierNotice}/read")->assertNoContent();
        $this->getJson('/api/notifications')->assertOk()->assertJsonPath('unread_count', 1);
        $this->getJson('/api/notifications', $main)->assertForbidden();
        $this->getJson('/api/payments')->assertOk()->assertJsonCount(2, 'data');
        $this->getJson('/api/payments', $main)->assertForbidden();
        $this->getJson("/api/payments/{$mainPayment->id}")->assertNotFound();
        $this->getJson("/api/payments/{$bankPayment->id}")->assertNotFound();
        $this->patchJson("/api/payments/{$mainPayment->id}/confirm")->assertNotFound();
        $this->patchJson("/api/payments/{$bankPayment->id}/confirm")->assertNotFound();
        $this->postJson('/api/admin/payment-methods/sham-cash/qr')->assertForbidden();
        $this->getJson('/api/Admininventory')->assertForbidden();
        $this->getJson('/api/Admincurrencies')->assertForbidden();
        $this->getJson('/api/Admininvoices')->assertOk()->assertJsonCount(0, 'data');

        $details = ['amount' => '22.98', 'currency_code' => 'USD'];
        $this->patchJson($cashUrl)->assertUnprocessable()->assertJsonValidationErrors(['amount', 'currency_code']);
        $this->patchJson($cashUrl, array_replace($details, ['amount' => '22.97']))->assertUnprocessable()->assertJsonValidationErrors('amount');
        $this->patchJson($cashUrl, array_replace($details, ['currency_code' => 'SYP']))->assertUnprocessable()->assertJsonValidationErrors('currency_code');
        $this->assertDatabaseMissing('invoices', ['sale_order_id' => $cashOrder]);
        $cashInvoice = $this->patchJson($cashUrl, $details)->assertOk()
            ->assertJsonPath('data.sale_order.status', 'paid')->assertJsonPath('data.collected_by', $cashier->id)->json('invoice.id');
        $this->patchJson($cashUrl, $details)->assertOk()->assertJsonPath('invoice.id', $cashInvoice);

        $shamDetails = ['amount' => $sham['sham_cash']['amount'], 'currency_code' => 'USD', 'transfer_reference' => 'EAST-001'];
        $this->patchJson($shamUrl, array_replace($shamDetails, ['amount' => '1']))->assertUnprocessable();
        $this->patchJson($shamUrl, array_replace($shamDetails, ['amount' => '1']))->assertUnprocessable();
        $this->assertDatabaseMissing('invoices', ['sale_order_id' => $shamOrder]);
        $shamInvoice = $this->patchJson($shamUrl, $shamDetails)->assertOk()
            ->assertJsonPath('data.sale_order.status', 'paid')->assertJsonPath('data.collected_by', $cashier->id)->json('invoice.id');
        $this->patchJson($shamUrl, $shamDetails)->assertOk()->assertJsonPath('invoice.id', $shamInvoice);
        $this->getJson("/api/Admininvoices/{$shamInvoice}")->assertOk();
        $this->getJson('/api/Admininvoices?filter[search]=inv-')->assertOk()->assertJsonCount(2, 'data');
        $this->assertDatabaseCount('invoices', 2);
        $this->assertDatabaseMissing('invoices', ['sale_order_id' => $bankOrder]);

        Sanctum::actingAs($owner);
        $mainInvoice = $this->patchJson("/api/payments/{$mainPayment->id}/confirm", ['amount' => '11.99', 'currency_code' => 'USD'], $main)
            ->assertOk()->json('invoice.id');
        $this->getJson('/api/Admininvoices', $main)->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/Admininvoices', $east)->assertOk()->assertJsonCount(2, 'data');

        Sanctum::actingAs($manager);
        $this->patchJson("/api/notifications/{$cashierNotice}/read", [], $east)->assertNotFound();
        $this->getJson('/api/notifications', $east)->assertOk()->assertJsonCount(4, 'data');
        $this->getJson('/api/Admininvoices', $main)->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/Admininvoices', $east)->assertOk()->assertJsonCount(2, 'data');
        $this->patchJson($cashUrl, $details, $east)->assertOk()
            ->assertJsonPath('invoice.id', $cashInvoice)->assertJsonPath('data.collected_by', $cashier->id);

        Sanctum::actingAs($cashier->fresh());
        $this->getJson("/api/Admininvoices/{$mainInvoice}")->assertNotFound();
        Sanctum::actingAs($customer);
        $inbox = $this->getJson('/api/notifications', $east)->assertOk()->assertJsonPath('unread_count', 7)->json('data');
        $this->assertCount(1, array_filter($inbox, fn ($entry) => $entry['type'] === 'payment_underpaid'));
        $this->assertCount(2, array_filter($inbox, fn ($entry) => $entry['type'] === 'payment_confirmed'));
        $this->assertCount(1, array_filter($inbox, fn ($entry) => $entry['type'] === 'transfer_submitted'));
        $this->patchJson('/api/notifications/read-all', [], $east)->assertNoContent();
        $this->getJson('/api/notifications', $east)->assertOk()->assertJsonPath('unread_count', 0);
        $this->getJson('/api/notifications', $main)->assertOk()->assertJsonPath('unread_count', 2);
        $this->patchJson('/api/notifications/'.$inbox[0]['id'].'/read', [], $main)->assertNotFound();
        $this->getJson("/api/my-orders/{$shamOrder}/sham-cash", $east)->assertOk()->assertJsonPath('invoice.id', $shamInvoice);
        $this->getJson("/api/my-orders/{$cashOrder}", $east)->assertOk()->assertJsonPath('invoice.id', $cashInvoice);
        $this->assertDatabaseCount('invoices', 3);
    }

    private function catalog(Store $store): array
    {
        $brand = (new Brand(['name' => 'Brand', 'description' => 'Test']))->forceFill(['store_id' => $store->id]);
        $brand->save();
        $category = (new Category(['name' => 'Category']))->forceFill(['store_id' => $store->id]);
        $category->save();
        $product = (new Product([
            'name' => 'Product', 'category_id' => $category->id, 'brand_id' => $brand->id, 'is_active' => true,
        ]))->forceFill(['store_id' => $store->id]);
        $product->save();
        $variant = (new productVariant(['sku' => 'SAME-SKU', 'product_id' => $product->id, 'price' => '10.99']))
            ->forceFill(['store_id' => $store->id]);
        $variant->save();
        (new inventory(['product_variant_id' => $variant->id, 'quantity' => 20]))
            ->forceFill(['store_id' => $store->id])->save();
        $shipping = (new ShippingMethods(['name' => 'Shipping', 'cost' => '1.00', 'estimated_days' => 2]))
            ->forceFill(['store_id' => $store->id]);
        $shipping->save();

        return [$product, $variant, $shipping];
    }
}
