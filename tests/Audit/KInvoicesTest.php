<?php

namespace Tests\Audit;

use App\Models\Invoices;
use App\Models\SaleOrders;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Audit\Support\AuditFixtures;
use Tests\TestCase;

/** Flow K: Invoices — generation at checkout, ownership, admin routes. */
class KInvoicesTest extends TestCase
{
    use AuditFixtures, RefreshDatabase;

    public function test_checkout_issues_one_invoice_on_confirmed_payment(): void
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
        $order = SaleOrders::sole();
        $this->assertDatabaseEmpty('invoices');
        $this->asUser($this->auditAdmin(['confirm payment']));
        $data = ['amount' => $order->payableAmount(), 'currency_code' => $order->currency_code];
        $this->patchJson("/api/payments/{$order->payment->id}/confirm", $data)->assertOk();
        $invoice = Invoices::sole();
        $this->assertNotEmpty($invoice->invoice_number);
        $this->patchJson("/api/payments/{$order->payment->id}/confirm", $data)->assertOk();
        $this->assertSame($invoice->id, Invoices::sole()->id);
    }

    public function test_user_lists_only_own_invoices(): void
    {
        $a = $this->auditUser();
        $b = $this->auditUser();
        $orderA = $this->auditOrder($a, ['status' => 'paid', 'payment_status' => 'paid']);
        $this->auditOrder($b, ['status' => 'paid', 'payment_status' => 'paid']);
        $this->asUser($a);
        $res = $this->getJson('/api/invoices');
        $res->assertOk();
        $res->assertJsonCount(1)->assertJsonPath('0.id', $orderA->invoice->id);
    }

    public function test_user_cannot_view_other_users_invoice(): void
    {
        $a = $this->auditUser();
        $b = $this->auditUser();
        $orderB = $this->auditOrder($b, ['status' => 'paid', 'payment_status' => 'paid']);
        $invoiceB = $orderB->invoice;
        $this->asUser($a);
        $this->getJson("/api/invoices/{$invoiceB->id}")->assertStatus(404);
    }

    public function test_admin_invoice_routes_require_permission(): void
    {
        $user = $this->auditUser();
        $this->asUser($user);
        $this->getJson('/api/Admininvoices')->assertStatus(403);
        $admin = $this->auditAdmin(['view invoices']);
        $this->asUser($admin);
        $this->getJson('/api/Admininvoices')->assertOk();
    }
}
