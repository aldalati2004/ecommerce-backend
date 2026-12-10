<?php

namespace Tests\Audit;

use App\Models\inventory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Audit\Support\AuditFixtures;
use Tests\TestCase;

/** Flow G: Orders — listing, show, status transitions, cancellation. */
class GOrdersTest extends TestCase
{
    use AuditFixtures, RefreshDatabase;

    public function test_my_orders_index_returns_only_own_orders(): void
    {
        $a = $this->auditUser();
        $b = $this->auditUser();
        $this->auditOrder($a);
        $this->auditOrder($b);
        $this->auditOrder($b);
        $this->asUser($a);
        $res = $this->getJson('/api/my-orders');
        $res->assertOk();
        $this->assertCount(1, $res->json());
    }

    public function test_my_orders_show_returns_order(): void
    {
        $user = $this->auditUser();
        $order = $this->auditOrder($user);
        $this->asUser($user);
        $this->getJson("/api/my-orders/{$order->id}")->assertOk()->assertJsonPath('id', $order->id);
    }

    public function test_cannot_cancel_shipped_or_delivered_order(): void
    {
        $admin = $this->auditAdmin(['update saleOrder']);
        foreach (['shipped', 'delivered'] as $status) {
            $order = $this->auditOrder($this->auditUser(), ['status' => $status]);
            $this->asUser($admin);
            $res = $this->patchJson("/api/saleOrder/{$order->id}/cancel");
            $this->assertContains($res->status(), [400, 409, 422],
                "G-2: {$status} order was cancelled (status ".$res->status().')');
            $this->assertNotSame('cancelled', $order->fresh()->status);
        }
    }

    public function test_cancel_pending_order_restores_stock_once(): void
    {
        $admin = $this->auditAdmin(['update saleOrder']);
        $user = $this->auditUser();
        $order = $this->auditOrder($user, ['status' => 'pending', 'quantity' => 2]);
        // auditOrder created its own variant+inventory with stock 10; find it
        $item = $order->sale_order_items()->first();
        $inv = inventory::where('product_variant_id', $item->product_variant_id)->first();
        $before = $inv->quantity;
        $this->asUser($admin);
        $this->patchJson("/api/saleOrder/{$order->id}/cancel")->assertOk();
        $this->assertEquals($before + 2, $inv->fresh()->quantity);
        // second cancel -> 422, no double restore
        $this->patchJson("/api/saleOrder/{$order->id}/cancel")->assertStatus(422);
        $this->assertEquals($before + 2, $inv->fresh()->quantity);
    }

    public function test_shipment_api_rejects_delivering_an_unshipped_order(): void
    {
        $this->asUser($this->auditAdmin(['update saleOrder']));
        $order = $this->auditOrder($this->auditUser(), ['status' => 'pending']);
        $this->patchJson("/api/saleOrder/{$order->id}/shipment", ['status' => 'delivered'])->assertUnprocessable();
        $this->assertSame('pending', $order->fresh()->status);
    }
}
