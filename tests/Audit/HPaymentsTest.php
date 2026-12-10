<?php

namespace Tests\Audit;

use App\Models\Payment;
use App\Models\PaymentMethod;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Audit\Support\AuditFixtures;
use Tests\TestCase;

/** Flow H: Payments — creation, duplicates, confirmation, precision. */
class HPaymentsTest extends TestCase
{
    use AuditFixtures, RefreshDatabase;

    public function test_confirming_payment_updates_order_status(): void
    {
        $admin = $this->auditAdmin(['confirm payment']);
        $order = $this->auditOrder($this->auditUser(), ['payment_status' => 'pending', 'invoice' => false]);
        $payment = Payment::where('sale_order_id', $order->id)->first();
        $this->asUser($admin);
        $this->patchJson("/api/payments/{$payment->id}/confirm", [
            'amount' => $order->payableAmount(), 'currency_code' => $order->currency_code,
        ])->assertOk();
        $this->assertSame('paid', $payment->fresh()->status);
        $this->assertSame('paid', $order->fresh()->status);
        $this->assertDatabaseHas('invoices', ['sale_order_id' => $order->id]);
    }

    /**
     * Step-1 claim 4 (CONFIRMED): checkout always creates a payment, so
     * POST /api/paymentuser for the same order is always rejected 422 —
     * the endpoint is dead code for the normal flow. Document, not a bug per se.
     */
    public function test_paymentuser_after_checkout_is_always_duplicate(): void
    {
        $user = $this->auditUser();
        [$variant] = $this->auditVariant(stock: 5);
        $this->auditCart($user, $variant, 1);
        $address = $this->auditAddress($user);
        $shipping = $this->auditShipping();
        $this->auditSeedCurrency();
        $this->asUser($user);
        $this->postJson('/api/saleOrder', [
            'address_id' => $address->id, 'shipping_method_id' => $shipping->id,
        ])->assertOk();
        $order = \App\Models\SaleOrders::first();
        $res = $this->postJson('/api/paymentuser', [
            'sale_order_id' => $order->id,
            'payment_method_id' => PaymentMethod::first()->id,
            'amount' => 1,
        ]);
        $this->assertSame(422, $res->status(), 'H-2: paymentuser should reject duplicate');
    }

    public function test_payment_amount_persists_large_values_with_fractional_precision(): void
    {
        $payment = $this->auditOrder($this->auditUser())->payment;
        $payment->update(['amount' => '1234567.8912']);
        $this->assertSame('1234567.8912', (string) $payment->fresh()->amount);
    }

    public function test_paymentuser_store_ignores_client_amount(): void
    {
        // StorePaymentRequest requires 'amount' but store() uses order total.
        // Verify client cannot underpay: create order without payment.
        $user = $this->auditUser();
        $order = $this->auditOrder($user, ['payment' => false, 'payment_status' => 'pending']);
        $this->asUser($user);
        $pm = PaymentMethod::firstOrCreate(['name' => 'cash'], ['is_active' => true]);
        $res = $this->postJson('/api/paymentuser', [
            'sale_order_id' => $order->id,
            'payment_method_id' => $pm->id,
            'amount' => 0.01, // client claims to pay 1 cent
        ]);
        // Expected: either 422 (amount mismatch) or stored amount = order total.
        if ($res->status() === 201) {
            $p = Payment::where('sale_order_id', $order->id)->first();
            $this->assertEquals($order->total_local ?? $order->total, $p->amount,
                'H-3: client-supplied amount was trusted');
        } else {
            $this->assertContains($res->status(), [400, 422]);
        }
    }
}
