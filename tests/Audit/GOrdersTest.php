<?php

namespace Tests\Audit;

use App\Models\inventory;
use App\Models\SaleOrders;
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

    /**
     * Step-1 claim 1 (CONFIRMED): GET /api/my-orders/{id} routes to
     * User\SaleOrdersController::show which does not exist -> 500.
     * Expected: 200 with own order or 404 for others'. EXPECTED TO FAIL.
     */
    public function test_my_orders_show_returns_order(): void
    {
        $user = $this->auditUser();
        $order = $this->auditOrder($user);
        $this->asUser($user);
        $res = $this->getJson("/api/my-orders/{$order->id}");
        $this->assertSame(200, $res->status(), 'G-1: my-orders/{id} should return the order, got '.$res->status());
    }

    /**
     * Step-1 claim 3 (CONFIRMED): Cancel_Order accepts ANY non-cancelled status
     * (pending/shipped/delivered) and performs no refund. Expected: only pending
     * orders cancellable. EXPECTED TO FAIL for shipped/delivered.
     */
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

    /**
     * Step-1 claim 8 (CONFIRMED): if the inventory row is missing, cancel
     * silently completes without restoring or erroring. Expected: error or flag.
     * EXPECTED TO FAIL.
     */
    public function test_cancel_with_missing_inventory_row_is_flagged(): void
    {
        $admin = $this->auditAdmin(['update saleOrder']);
        $order = $this->auditOrder($this->auditUser(), ['status' => 'pending']);
        $item = $order->sale_order_items()->first();
        inventory::where('product_variant_id', $item->product_variant_id)->delete();
        $this->asUser($admin);
        $res = $this->patchJson("/api/saleOrder/{$order->id}/cancel");
        // Acceptable: 200 with warning, or 4xx/5xx — NOT silent success with no trace.
        // We assert the response must mention the missing inventory somehow.
        $this->assertTrue(
            $res->status() !== 200 || str_contains(json_encode($res->json()), 'inventor') || str_contains(json_encode($res->json()), 'stock'),
            'G-3: cancel silently skipped missing inventory row'
        );
    }

    /**
     * Claim 3b: status check is outside the transaction and the order row is not
     * locked -> two concurrent cancels can both pass the check and double-restore.
     * True parallelism cannot be simulated in PHPUnit; documented as CONFIRMED
     * by code reading (status check before DB::transaction, no lockForUpdate on
     * the order). This sequential test passes but does not disprove the race.
     */
    public function test_order_status_enum_has_no_transition_guard_documented(): void
    {
        // Documentation test: SaleOrders has no state-machine; any code path can
        // set any status. Assert the enum values exist as expected.
        $order = $this->auditOrder($this->auditUser(), ['status' => 'pending']);
        $order->update(['status' => 'delivered']); // no guard prevents this
        $this->assertSame('delivered', $order->fresh()->status);
    }
}
