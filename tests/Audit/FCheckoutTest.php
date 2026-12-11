<?php

namespace Tests\Audit;

use App\Models\PaymentMethod;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Audit\Support\AuditFixtures;
use Tests\TestCase;

/** Flow F: Checkout — validation, atomicity, currency snapshot, payment method. */
class FCheckoutTest extends TestCase
{
    use AuditFixtures, RefreshDatabase;

    private function checkoutOk(array $extra = []): array
    {
        $user = $this->auditUser();
        [$variant] = $this->auditVariant(stock: 10, price: 50);
        $this->auditCart($user, $variant, 2);
        $address = $this->auditAddress($user);
        $shipping = $this->auditShipping(10);
        $this->auditSeedCurrency();
        $this->asUser($user);

        return array_merge([
            'address_id' => $address->id,
            'shipping_method_id' => $shipping->id,
        ], $extra);
    }

    public function test_checkout_creates_order_and_pending_payment_then_clears_cart(): void
    {
        $payload = $this->checkoutOk();
        $res = $this->postJson('/api/saleOrder', $payload);
        $res->assertOk();
        $this->assertEquals(1, \App\Models\SaleOrders::count());
        $this->assertEquals(1, \App\Models\Payment::count());
        $this->assertDatabaseHas('payments', ['status' => 'pending']);
        $this->assertDatabaseEmpty('invoices');
        $this->assertEquals(0, \App\Models\CartItems::count());
    }

    public function test_checkout_with_x_currency_snapshots_rate(): void
    {
        $payload = $this->checkoutOk();
        $this->withHeader('X-Currency', 'EUR')
            ->postJson('/api/saleOrder', $payload)->assertOk();
        $order = \App\Models\SaleOrders::first();
        $this->assertSame('EUR', $order->currency_code);
        $this->assertNotNull($order->exchange_rate);
        $this->assertNotNull($order->total_usd);
        $this->assertNotNull($order->total_local);
    }

    public function test_checkout_empty_cart_422(): void
    {
        $user = $this->auditUser();
        $this->auditSeedCurrency();
        $address = $this->auditAddress($user);
        $shipping = $this->auditShipping();
        $this->asUser($user);
        $this->postJson('/api/saleOrder', [
            'address_id' => $address->id, 'shipping_method_id' => $shipping->id,
        ])->assertStatus(422);
    }

    public function test_checkout_foreign_address_rejected_by_validation(): void
    {
        $payload = $this->checkoutOk();
        $other = $this->auditUser();
        $foreign = $this->auditAddress($other);
        $payload['address_id'] = $foreign->id;
        $this->postJson('/api/saleOrder', $payload)->assertStatus(422);
    }

    public function test_checkout_insufficient_stock_rolls_back(): void
    {
        $user = $this->auditUser();
        [$variant, $inv] = $this->auditVariant(stock: 1);
        $this->auditCart($user, $variant, 5);
        $address = $this->auditAddress($user);
        $shipping = $this->auditShipping();
        $this->auditSeedCurrency();
        $this->asUser($user);
        $this->postJson('/api/saleOrder', [
            'address_id' => $address->id, 'shipping_method_id' => $shipping->id,
        ])->assertStatus(422);
        $this->assertEquals(0, \App\Models\SaleOrders::count());
        $this->assertEquals(0, \App\Models\Payment::count());
        $this->assertEquals(1, \App\Models\CartItems::count()); // cart preserved
        $this->assertEquals(1, $inv->fresh()->quantity);
    }

    /**
     * Finding F-1 (Step-1 claim 5): with zero active payment methods,
     * resolvePaymentMethod throws RuntimeException inside the transaction -> HTTP 500.
     * Expected: clean 4xx business error. This test asserts the EXPECTED behavior
     * and is EXPECTED TO FAIL until fixed.
     */
    public function test_checkout_without_active_payment_method_returns_clean_error(): void
    {
        $payload = $this->checkoutOk();
        \App\Models\PaymentMethod::query()->update(['is_active' => false]);
        $res = $this->postJson('/api/saleOrder', $payload);
        $this->assertContains($res->status(), [400, 409, 422, 503],
            'F-1: expected clean business error, got '.$res->status().' (500 = unhandled RuntimeException)');
    }

    /**
     * Finding F-2 (Step-1 claim 7): product deactivated AFTER add-to-cart can still
     * be purchased — checkout checks null relations but not product.is_active.
     * Expected: 422. EXPECTED TO FAIL until fixed.
     */
    public function test_checkout_rejects_inactive_product(): void
    {
        $user = $this->auditUser();
        [$variant, , $product] = $this->auditVariant(stock: 10);
        $this->auditCart($user, $variant, 1);
        $address = $this->auditAddress($user);
        $shipping = $this->auditShipping();
        $this->auditSeedCurrency();
        $product->update(['is_active' => false]); // deactivate after cart add
        $this->asUser($user);
        $res = $this->postJson('/api/saleOrder', [
            'address_id' => $address->id, 'shipping_method_id' => $shipping->id,
        ]);
        $this->assertContains($res->status(), [400, 409, 422],
            'F-2: inactive product was purchasable, status '.$res->status());
    }

    public function test_checkout_payment_method_inactive_rejected(): void
    {
        $payload = $this->checkoutOk();
        $inactive = PaymentMethod::create(['name' => 'dead', 'is_active' => false]);
        $payload['payment_method_id'] = $inactive->id;
        $this->postJson('/api/saleOrder', $payload)->assertStatus(422);
    }
}
