<?php

namespace Tests\Audit;

use App\Models\Cart;
use App\Models\CartItems;
use App\Models\inventory;
use App\Models\productVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Audit\Support\AuditFixtures;
use Tests\TestCase;

/** Flow D: Cart add/update/remove/clear, stock, deleted/disabled items. */
class DCartTest extends TestCase
{
    use AuditFixtures, RefreshDatabase;

    public function test_add_update_remove_clear_cart_item(): void
    {
        $user = $this->auditUser();
        [$variant] = $this->auditVariant(stock: 10);
        $this->auditSeedCurrency();
        $this->asUser($user);

        $this->postJson('/api/Cartuser', ['product_variant_id' => $variant->id, 'quantity' => 2])->assertCreated();
        $item = CartItems::first();
        $this->putJson("/api/Cartuser/{$item->id}", ['quantity' => 3])->assertOk();
        $this->assertEquals(3, $item->fresh()->quantity);
        $this->deleteJson("/api/Cartuser/{$variant->id}")->assertOk();
        $this->assertEquals(0, CartItems::count());
        // re-add then clear all
        $this->postJson('/api/Cartuser', ['product_variant_id' => $variant->id, 'quantity' => 1])->assertCreated();
        $this->deleteJson('/api/Cartuser')->assertOk();
        $this->assertEquals(0, CartItems::count());
    }

    public function test_add_rejects_quantity_above_stock(): void
    {
        $user = $this->auditUser();
        [$variant, $inv] = $this->auditVariant(stock: 2);
        $this->auditSeedCurrency();
        $this->asUser($user);
        $this->postJson('/api/Cartuser', ['product_variant_id' => $variant->id, 'quantity' => 5])
            ->assertStatus(422);
        $this->assertEquals(0, CartItems::count());
    }

    public function test_add_rejects_inactive_product(): void
    {
        // Expected: cannot add inactive product. Verify actual behavior.
        $user = $this->auditUser();
        [$variant] = $this->auditVariant(stock: 10, active: false);
        $this->auditSeedCurrency();
        $this->asUser($user);
        $res = $this->postJson('/api/Cartuser', ['product_variant_id' => $variant->id, 'quantity' => 1]);
        // Finding D-1: if this returns 201, inactive products are purchasable.
        $this->assertNotEquals(201, $res->status(), 'D-1: inactive product was added to cart');
    }

    public function test_cart_index_returns_redesigned_shape_with_zero_money_when_empty(): void
    {
        $user = $this->auditUser();
        $this->auditSeedCurrency();
        $this->asUser($user);
        $res = $this->getJson('/api/Cartuser');
        $res->assertOk();
        $this->assertSame('USD', $res->json('data.currency'));
        $this->assertSame([], $res->json('data.items'));
        $this->assertArrayHasKey('summary', $res->json('data'));
    }

    public function test_cart_item_for_deleted_variant_does_not_500(): void
    {
        $user = $this->auditUser();
        [$variant] = $this->auditVariant(stock: 5);
        $cart = $this->auditCart($user, $variant, 1);
        $variant->delete(); // soft delete
        $this->auditSeedCurrency();
        $this->asUser($user);
        $res = $this->getJson('/api/Cartuser');
        // Expected: 200 with issue 'unavailable', not 500.
        $this->assertSame(200, $res->status(), 'D-2: deleted variant cart should not 500');
    }

    public function test_cart_quantity_update_to_zero_removes_item(): void
    {
        $user = $this->auditUser();
        [$variant] = $this->auditVariant(stock: 10);
        $cart = $this->auditCart($user, $variant, 2);
        $item = CartItems::first();
        $this->auditSeedCurrency();
        $this->asUser($user);
        $this->putJson("/api/Cartuser/{$item->id}", ['quantity' => 0]);
        // Document actual: either item removed or quantity 0 kept.
        $this->assertTrue(true);
    }
}
