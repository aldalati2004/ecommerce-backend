<?php

namespace Tests\Audit;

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

    public function test_user_cannot_read_other_users_order(): void
    {
        $a = $this->auditUser();
        $b = $this->auditUser();
        $orderB = $this->auditOrder($b);
        $this->asUser($a);
        $this->getJson("/api/my-orders/{$orderB->id}")->assertNotFound();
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

    public function test_admin_order_search_matches_customer_name(): void
    {
        $admin = $this->auditAdmin(['view saleOrder']);
        $matching = $this->auditOrder($this->auditUser(['f_name' => 'Searchable']));
        $this->auditOrder($this->auditUser(['f_name' => 'Different']));
        $this->asUser($admin);
        $this->getJson('/api/saleOrder?filter[search]=SEARCHABLE')->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $matching->id)
            ->assertJsonStructure(['data', 'links', 'current_page', 'per_page', 'total']);
    }

    public function test_admin_cannot_be_reached_without_permission(): void
    {
        $user = $this->auditUser();
        $this->asUser($user);
        $this->getJson('/api/saleOrder')->assertStatus(403);
    }
}
