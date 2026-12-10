<?php

namespace Tests\Audit;

use App\Models\inventory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Audit\Support\AuditFixtures;
use Tests\TestCase;

/** Flow B: Authorization / IDOR across id-taking endpoints. */
class BAuthorizationTest extends TestCase
{
    use AuditFixtures, RefreshDatabase;

    public function test_user_cannot_read_or_modify_other_users_address(): void
    {
        $a = $this->auditUser();
        $b = $this->auditUser();
        $addrB = $this->auditAddress($b);
        $this->asUser($a);
        $this->putJson("/api/addressuser/{$addrB->id}", ['city' => 'hacked'])->assertStatus(404);
        $this->deleteJson("/api/addressuser/{$addrB->id}")->assertStatus(404);
        $this->assertEquals('city', $addrB->fresh()->city);
    }

    public function test_user_cannot_read_other_users_order_or_invoice_or_payment(): void
    {
        $a = $this->auditUser();
        $b = $this->auditUser();
        $orderB = $this->auditOrder($b);
        $this->asUser($a);
        // my-orders/{id} is routed to a missing show() -> 500. Expected 404/403.
        // Finding B-1: route points at non-existent method (also Step-1 claim 1).
        $res = $this->getJson("/api/my-orders/{$orderB->id}");
        $this->assertContains($res->status(), [403, 404], 'B-1: expected clean denial, got '.$res->status());
    }

    public function test_user_payment_for_other_users_order_is_denied(): void
    {
        $a = $this->auditUser();
        $b = $this->auditUser();
        $orderB = $this->auditOrder($b, ['payment' => false]);
        $this->asUser($a);
        $this->postJson('/api/paymentuser', [
            'sale_order_id' => $orderB->id,
            'payment_method_id' => \App\Models\PaymentMethod::firstOrCreate(['name' => 'cash'], ['is_active' => true])->id,
            'amount' => 1,
        ])->assertStatus(404);
    }

    public function test_user_cannot_modify_other_users_cart_item(): void
    {
        $a = $this->auditUser();
        $b = $this->auditUser();
        [$variant] = $this->auditVariant();
        $this->auditCart($b, $variant, 2);
        $cartB = \App\Models\Cart::where('user_id', $b->id)->first();
        $itemB = $cartB->cartitems()->first();
        \App\Models\Cart::firstOrCreate(['user_id' => $a->id]); // A needs own cart to reach item lookup
        $this->asUser($a);
        $this->putJson("/api/Cartuser/{$itemB->id}", ['quantity' => 9])->assertStatus(404);
        $this->deleteJson("/api/Cartuser/{$variant->id}")->assertStatus(404);
        $this->assertEquals(2, $itemB->fresh()->quantity);
    }

    public function test_admin_order_search_uses_nonexistent_name_column(): void
    {
        // Finding B-2 (CONFIRMED): Admin\SaleOrdersController search filters users.name
        // which does not exist (users has f_name/l_name) -> SQL error 500.
        $admin = $this->auditAdmin(['view saleOrder']);
        $this->auditOrder($this->auditUser());
        $this->asUser($admin);
        $res = $this->getJson('/api/saleOrder?filter[search]=audit');
        $this->assertSame(200, $res->status(), 'B-2: admin order search should not 500, got '.$res->status());
    }

    public function test_admin_cannot_be_reached_without_permission(): void
    {
        $user = $this->auditUser();
        $this->asUser($user);
        $this->getJson('/api/saleOrder')->assertStatus(403);
    }
}
