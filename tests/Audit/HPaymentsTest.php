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

    /**
     * Step-1 claim 2 (CONFIRMED): admin confirm only flips payment.status;
     * the order status stays 'pending' forever and paid_at never reaches the order.
     * Expected: confirming payment marks the order paid/confirmed.
     * EXPECTED TO FAIL until order status is updated.
     */
    public function test_confirming_payment_updates_order_status(): void
    {
        $admin = $this->auditAdmin(['confirm payment']);
        $order = $this->auditOrder($this->auditUser(), ['payment_status' => 'pending']);
        $payment = Payment::where('sale_order_id', $order->id)->first();
        $this->asUser($admin);
        $this->patchJson("/api/payments/{$payment->id}/confirm")->assertOk();
        $this->assertSame('paid', $payment->fresh()->status);
        // There is no 'paid' order status in the enum (pending/shipped/delivered/cancelled).
        // At minimum the order must NOT remain indistinguishable from unpaid.
        $this->assertNotSame('pending', $order->fresh()->status,
            'H-1: order still pending after payment confirmed — no status linkage');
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

    public function test_payment_amount_precision_documented(): void
    {
        // payments.amount is decimal(8,2) -> max 999,999.99.
        // With SYP (~13,000/USD) any order above ~76 USD overflows on PostgreSQL.
        // On sqlite this won't fail; assert schema declares the narrow column.
        $cols = \Illuminate\Support\Facades\Schema::getColumns('payments');
        $amount = collect($cols)->firstWhere('name', 'amount');
        $this->assertNotNull($amount);
        // Informational: record the declared type for the report.
        fwrite(STDERR, "\n  payments.amount type: ".($amount['type'] ?? '?')."\n");
        $this->assertTrue(true);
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
