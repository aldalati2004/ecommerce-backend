<?php

namespace Tests\Audit;

use App\Models\inventory;
use App\Models\productVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Audit\Support\AuditFixtures;
use Tests\TestCase;

/** Flow I: Inventory — deduction, restore, admin issuance, negative stock. */
class IInventoryTest extends TestCase
{
    use AuditFixtures, RefreshDatabase;

    public function test_checkout_decrements_stock(): void
    {
        $user = $this->auditUser();
        [$variant, $inv] = $this->auditVariant(stock: 10);
        $this->auditCart($user, $variant, 3);
        $address = $this->auditAddress($user);
        $shipping = $this->auditShipping();
        $this->auditSeedCurrency();
        $this->asUser($user);
        $this->postJson('/api/saleOrder', [
            'address_id' => $address->id, 'shipping_method_id' => $shipping->id,
        ])->assertOk();
        $this->assertEquals(7, $inv->fresh()->quantity);
    }

    public function test_inventory_never_goes_negative_via_cart(): void
    {
        $user = $this->auditUser();
        [$variant, $inv] = $this->auditVariant(stock: 1);
        $this->auditCart($user, $variant, 1);
        $address = $this->auditAddress($user);
        $shipping = $this->auditShipping();
        $this->auditSeedCurrency();
        $this->asUser($user);
        $this->postJson('/api/saleOrder', [
            'address_id' => $address->id, 'shipping_method_id' => $shipping->id,
        ])->assertOk();
        $this->assertEquals(0, $inv->fresh()->quantity);
        // second order attempt should fail
        $this->auditCart($user, $variant, 1);
        $this->postJson('/api/saleOrder', [
            'address_id' => $address->id, 'shipping_method_id' => $shipping->id,
        ])->assertStatus(422);
    }

    /**
     * Finding I-1 (Step-1 claim 6): Admin Internal_Issuance does
     * where()->first() then decreaseStock() with no transaction/lock —
     * check-then-act race. Sequential test documents current contract;
     * true parallel oversell cannot be simulated. CONFIRMED by code reading.
     */
    public function test_admin_issuance_rejects_insufficient_stock(): void
    {
        $admin = $this->auditAdmin(['update inventories']);
        [$variant, $inv] = $this->auditVariant(stock: 2);
        $this->asUser($admin);
        $res = $this->putJson('/api/Admininventory', [
            'product_variant_id' => $variant->id, 'quantity' => 5,
        ]);
        $this->assertContains($res->status(), [400, 422]);
        $this->assertEquals(2, $inv->fresh()->quantity);
    }

    public function test_admin_issuance_success_decrements(): void
    {
        $admin = $this->auditAdmin(['update inventories']);
        [$variant, $inv] = $this->auditVariant(stock: 5);
        $this->asUser($admin);
        $this->putJson('/api/Admininventory', [
            'product_variant_id' => $variant->id, 'quantity' => 2,
        ])->assertOk();
        $this->assertEquals(3, $inv->fresh()->quantity);
    }

    public function test_inventory_model_decreaseStock_throws_when_insufficient(): void
    {
        [, $inv] = $this->auditVariant(stock: 1);
        // inventory::decreaseStock throws RuntimeException (not InvalidArgumentException).
        $this->expectException(\RuntimeException::class);
        $inv->decreaseStock(5);
    }
}
