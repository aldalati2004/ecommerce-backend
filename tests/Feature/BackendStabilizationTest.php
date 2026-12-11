<?php

namespace Tests\Feature;

use App\Models\OrderNotification;
use App\Models\PaymentMethod;
use App\Models\SaleOrders;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\Models\Role;
use Tests\Audit\Support\AuditFixtures;
use Tests\TestCase;

class BackendStabilizationTest extends TestCase
{
    use AuditFixtures, RefreshDatabase;

    public function test_login_limits_equivalent_identifiers_independently_and_resets_after_the_window(): void
    {
        config(['auth.api_login.identity_attempts_per_minute' => 2]);
        $user = $this->auditUser(['email' => 'buyer@example.test', 'phone' => '+963944123456'])
            ->assignRole(Role::findOrCreate('user', 'web'));
        foreach (['BUYER@example.test', 'buyer@example.test'] as $email) {
            $this->postJson('/api/login', ['email' => $email, 'password' => 'wrong-password'])->assertUnauthorized();
        }
        $this->postJson('/api/login', ['email' => 'Buyer@Example.Test', 'password' => 'password123'])
            ->assertTooManyRequests()->assertHeader('Retry-After')->assertJsonMissingPath('Token');
        $this->postJson('/api/login', ['email' => 'another@example.test', 'password' => 'wrong-password'])->assertUnauthorized();
        foreach (['0944 123 456', '+963 (944) 123-456'] as $phone) {
            $this->postJson('/api/login', ['phone' => $phone, 'password' => 'wrong-password'])->assertUnauthorized();
        }
        $this->postJson('/api/login', ['phone' => '+963944123456', 'password' => 'password123'])
            ->assertTooManyRequests()->assertHeader('Retry-After')->assertJsonMissingPath('Token');
        $this->assertSame(0, $user->tokens()->count());
        $this->travel(61)->seconds();
        $this->postJson('/api/login', ['phone' => '0944123456', 'password' => 'password123', 'audience' => 'workspace'])
            ->assertOk()->assertJsonPath('workspace', 'shop')->assertJsonStructure(['Token']);
        $this->postJson('/api/login', ['email' => 'BUYER@EXAMPLE.TEST', 'password' => 'password123'])
            ->assertOk()->assertJsonStructure(['Token']);
    }

    public function test_login_limits_a_single_peer_across_accounts_without_trusting_forwarded_headers(): void
    {
        config(['auth.api_login.ip_attempts_per_minute' => 2]);
        foreach (['one@example.test', 'two@example.test'] as $email) {
            $this->postJson('/api/login', ['email' => $email, 'password' => 'wrong-password'])->assertUnauthorized();
        }
        $this->postJson('/api/login', ['email' => 'three@example.test', 'password' => 'wrong-password'], ['X-Forwarded-For' => '192.0.2.1'])
            ->assertTooManyRequests();
    }

    public function test_profile_normalizes_phone_and_rejects_another_accounts_equivalent_number(): void
    {
        $customer = $this->auditUser(['phone' => '+963944123456'])->assignRole(Role::findOrCreate('user', 'web'));
        $this->auditUser(['phone' => '+963944567890']);
        $this->asUser($customer)->putJson('/api/userme', ['phone' => '0944 123 456'])
            ->assertOk()->assertJsonPath('user.phone', '+963944123456');
        $this->putJson('/api/userme', ['phone' => '0944 567 890'])->assertUnprocessable()->assertJsonValidationErrors('phone');
        $this->putJson('/api/userme', ['phone' => ''])->assertUnprocessable()->assertJsonValidationErrors('phone');
        $this->putJson('/api/userme', ['phone' => '1111111111'])->assertUnprocessable()->assertJsonValidationErrors('phone');
        $this->putJson('/api/userme', ['f_name' => 'Fixture'])->assertOk()->assertJsonPath('user.f_name', 'Fixture');
        $customer->forceFill(['phone_verified_at' => now()])->save();
        $this->putJson('/api/userme', ['phone' => '+1 202 555 0123'])->assertOk()
            ->assertJsonPath('user.phone', '+12025550123')->assertJsonPath('user.phone_verified_at', null);
        $this->postJson('/api/login', ['phone' => '+1 (202) 555-0123', 'password' => 'password123', 'audience' => 'workspace'])
            ->assertOk()->assertJsonPath('workspace', 'shop')->assertJsonStructure(['Token']);
    }

    public function test_admin_profile_update_ignores_the_target_and_email_changes_require_verification(): void
    {
        Mail::fake();
        $customer = $this->auditUser(['phone' => '+963944123456'])->assignRole(Role::findOrCreate('user', 'web'));
        $other = $this->auditUser(['email' => 'Other@Example.test', 'phone' => '+963944567890']);
        $owner = $this->auditUser()->assignRole(Role::findOrCreate('super_admin', 'web'));
        $this->asUser($owner)->putJson("/api/userAdmin/{$customer->id}", ['phone' => '0944 123 456'])
            ->assertOk()->assertJsonPath('user.phone', '+963944123456');
        $this->putJson("/api/userAdmin/{$customer->id}", ['phone' => $other->phone])->assertUnprocessable()
            ->assertJsonValidationErrors('phone');
        $this->asUser($customer)->putJson('/api/userme', ['email' => 'OTHER@example.test'])
            ->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->putJson('/api/userme', ['email' => 'NewBuyer@Example.test'])
            ->assertOk()->assertJsonPath('user.email', 'newbuyer@example.test')
            ->assertJsonPath('email_verification_required', true);
        $this->getJson('/api/my-orders')->assertForbidden();
    }

    public function test_checkout_address_is_shared_by_order_and_invoice_readers_after_profile_edits_and_deletion(): void
    {
        $this->auditSeedCurrency();
        $buyer = $this->auditUser();
        $address = $this->auditAddress($buyer);
        $shipping = $this->auditShipping();
        [$variant] = $this->auditVariant();
        $this->auditCart($buyer, $variant, 1);
        $checkout = ['address_id' => $address->id, 'shipping_method_id' => $shipping->id];
        $this->asUser($buyer);
        $old = $this->postJson('/api/saleOrder', $checkout)->assertOk()->json('order.id');
        $this->putJson("/api/addressuser/{$address->id}", ['city' => 'New city'])->assertOk();
        $this->auditCart($buyer, $variant, 1);
        $new = $this->postJson('/api/saleOrder', $checkout)->assertOk()->json('order.id');
        $this->deleteJson("/api/addressuser/{$address->id}")->assertOk();
        $this->getJson("/api/my-orders/{$old}")->assertOk()->assertJsonPath('address.city', 'city')
            ->assertJsonMissingPath('address_snapshot');
        $this->getJson("/api/my-orders/{$new}")->assertOk()->assertJsonPath('address.city', 'New city');
        $this->postJson('/api/saleOrder', $checkout)->assertUnprocessable()->assertJsonValidationErrors('address_id');
        $order = SaleOrders::findOrFail($old);
        $staff = $this->auditAdmin(['view saleOrder', 'view invoices', 'confirm payment']);
        $this->asUser($staff)->getJson("/api/saleOrder/{$old}")->assertOk()->assertJsonPath('address.city', 'city');
        $this->getJson("/api/saleOrder?filter[search]={$old}")->assertOk()->assertJsonPath('data.0.address.city', 'city');
        $invoice = $this->patchJson("/api/payments/{$order->payment->id}/confirm", [
            'amount' => $order->payableAmount(), 'currency_code' => $order->currency_code,
        ])->assertOk()->json('invoice.id');
        $this->getJson("/api/Admininvoices/{$invoice}")->assertOk()->assertJsonPath('sale_order.address.city', 'city');
        $this->asUser($buyer)->getJson("/api/invoices/{$invoice}")->assertOk()->assertJsonPath('sale_order.address.city', 'city');
        $this->asUser($this->auditUser())->getJson("/api/my-orders/{$old}")->assertNotFound();
        $this->getJson("/api/invoices/{$invoice}")->assertNotFound();
    }

    public function test_legacy_payment_waits_for_exact_collection_before_issuing_one_invoice(): void
    {
        $this->auditSeedCurrency();
        $customer = $this->auditUser();
        [$variant] = $this->auditVariant();
        $this->auditCart($customer, $variant, 1);
        $method = PaymentMethod::create(['name' => 'Manual collection', 'is_active' => true]);
        $this->asUser($customer)->postJson('/api/saleOrder', [
            'address_id' => $this->auditAddress($customer)->id,
            'shipping_method_id' => $this->auditShipping()->id,
            'payment_method_id' => $method->id,
        ])->assertOk();
        $order = SaleOrders::sole();
        $payment = $order->payment;
        $this->assertDatabaseEmpty('invoices');
        $this->getJson('/api/invoices')->assertExactJson([]);
        $this->getJson("/api/my-orders/{$order->id}")->assertOk()->assertJsonPath('invoice', null);

        $this->asUser($this->auditAdmin(['confirm payment']));
        $url = "/api/payments/{$payment->id}/confirm";
        $this->patchJson($url)->assertUnprocessable()->assertJsonValidationErrors(['amount', 'currency_code']);
        foreach ([['59.99', 'USD', 'amount'], ['60.01', 'USD', 'amount'], ['60', 'SYP', 'currency_code']] as [$amount, $currency, $field]) {
            $this->patchJson($url, ['amount' => $amount, 'currency_code' => $currency])
                ->assertUnprocessable()->assertJsonValidationErrors($field);
        }
        $this->assertSame('pending', $order->fresh()->status);
        $this->assertDatabaseEmpty('invoices');
        $method->update(['name' => 'Changed later']);
        $data = ['amount' => $order->payableAmount(), 'currency_code' => $order->currency_code];
        $invoice = $this->patchJson($url, $data)->assertOk()->assertJsonPath('data.sale_order.status', 'paid')->json('invoice');
        $this->assertNotEmpty($invoice['id']);
        $this->patchJson($url, $data)->assertOk()->assertJsonPath('invoice.id', $invoice['id']);
        $this->assertDatabaseCount('invoices', 1);
        $this->asUser($customer)->getJson('/api/invoices')->assertOk()->assertJsonPath('0.id', $invoice['id']);
    }

    public function test_soft_deleted_customer_has_no_usable_bearer_token_and_financial_records_survive(): void
    {
        $customer = $this->auditUser()->assignRole(Role::findOrCreate('user', 'web'));
        $order = $this->auditOrder($customer, ['status' => 'paid', 'payment_status' => 'paid']);
        $login = ['email' => $customer->email, 'password' => 'password123', 'audience' => 'workspace'];
        $first = $this->postJson('/api/login', $login)->assertOk()->json('Token');
        $second = $this->postJson('/api/login', $login)->assertOk()->json('Token');
        $this->withToken($second)->getJson('/api/userme')->assertOk();
        $this->app['auth']->forgetGuards();
        $this->withToken($first)->deleteJson('/api/userme')->assertOk();
        $this->app['auth']->forgetGuards();
        $this->withToken($second)->getJson('/api/userme')->assertUnauthorized();
        $this->postJson('/api/login', $login)->assertUnauthorized();
        $this->assertSoftDeleted($customer);
        $this->assertDatabaseHas('sale_orders', ['id' => $order->id, 'status' => 'paid']);
        $this->assertDatabaseHas('payments', ['sale_order_id' => $order->id, 'status' => 'paid']);
        $this->assertDatabaseHas('invoices', ['sale_order_id' => $order->id]);
    }

    public function test_historical_unpaid_invoice_is_preserved_and_reused_after_verified_collection(): void
    {
        $customer = $this->auditUser();
        $order = $this->auditOrder($customer);
        $method = PaymentMethod::create(['name' => 'Historical manual method', 'is_active' => true]);
        $payment = $order->payment;
        $payment->forceFill(['payment_method_id' => $method->id, 'payment_method_name' => $method->name])->save();
        $record = $order->invoice;
        $this->asUser($customer)->getJson("/api/invoices/{$record->id}")->assertNotFound();
        $this->assertDatabaseHas('invoices', ['id' => $record->id]);
        $this->asUser($this->auditAdmin(['confirm payment']))->patchJson("/api/payments/{$payment->id}/confirm", [
            'amount' => $order->payableAmount(), 'currency_code' => $order->currency_code,
        ])->assertOk()->assertJsonPath('invoice.id', $record->id);
        $this->assertDatabaseCount('invoices', 1);
        $this->asUser($customer)->getJson("/api/invoices/{$record->id}")->assertOk()->assertJsonPath('id', $record->id);
    }

    public function test_web_session_for_deleted_customer_cannot_return_to_the_cart(): void
    {
        $user = $this->auditUser()->assignRole(Role::findOrCreate('user', 'web'));
        $this->post('/shop/login', ['email' => $user->email, 'password' => 'password123'])->assertRedirect('/shop');
        $this->get('/shop')->assertOk()->assertSee('data-section="cart"', false);
        // This is the same account deletion the API performs. Keep the existing session payload.
        $user->delete();
        $this->app['auth']->forgetGuards();
        $this->get('/shop')->assertOk()->assertDontSee('data-section="cart"', false);
        $this->assertGuest('web');
    }

    public function test_cancellation_rejects_missing_inventory_without_partial_restock_or_notification(): void
    {
        $buyer = $this->auditUser();
        $order = $this->auditOrder($buyer, ['invoice' => false]);
        $item = $order->sale_order_items()->sole();
        $quantity = $item->productVariant->inventory->quantity;
        [$variant, $missing] = $this->auditVariant();
        $order->sale_order_items()->create([
            'product_variant_id' => $variant->id, 'sku' => $variant->sku,
            'product_name' => $variant->product->name, 'quantity' => 1, 'unit_price' => '50',
        ]);
        $missing->delete();
        $this->asUser($this->auditAdmin(['update saleOrder']))
            ->patchJson("/api/saleOrder/{$order->id}/cancel")->assertUnprocessable()->assertJsonValidationErrors('order');
        $this->asUser($buyer)->patchJson("/api/my-orders/{$order->id}/cancel")
            ->assertUnprocessable()->assertJsonValidationErrors('order');
        $this->assertSame($quantity, $item->productVariant->inventory()->sole()->quantity);
        $this->assertSame('pending', $order->fresh()->status);
        $this->assertSame(0, OrderNotification::count());
    }
}
