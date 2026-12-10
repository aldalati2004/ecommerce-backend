<?php

namespace Tests\Audit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Audit\Support\AuditFixtures;
use Tests\TestCase;

/** Flow K: Invoices — generation at checkout, ownership, admin routes. */
class KInvoicesTest extends TestCase
{
    use AuditFixtures, RefreshDatabase;

    public function test_checkout_generates_invoice(): void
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
        $this->assertEquals(1, \App\Models\Invoices::count());
        $this->assertNotEmpty(\App\Models\Invoices::first()->invoice_number);
    }

    public function test_user_lists_only_own_invoices(): void
    {
        $a = $this->auditUser();
        $b = $this->auditUser();
        $orderA = $this->auditOrder($a);
        $orderB = $this->auditOrder($b);
        $this->asUser($a);
        $res = $this->getJson('/api/invoices');
        $res->assertOk();
        $this->assertCount(1, $res->json('data') ?? $res->json());
    }

    public function test_user_cannot_view_other_users_invoice(): void
    {
        $a = $this->auditUser();
        $b = $this->auditUser();
        $orderB = $this->auditOrder($b);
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
