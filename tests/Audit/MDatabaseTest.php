<?php

namespace Tests\Audit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\Audit\Support\AuditFixtures;
use Tests\TestCase;

/** Flow M: Database integrity — schema assertions from migrations. */
class MDatabaseTest extends TestCase
{
    use AuditFixtures, RefreshDatabase;

    public function test_payments_amount_column_is_wide_enough_for_local_currency(): void
    {
        // F-001 fix: payments.amount + sale_orders.total store LOCAL currency
        // (SYP ~13,000/USD). They were decimal(8,2)/(10,2) -> overflow.
        // Migration 2026_11_22_000001 widened them to decimal(16,4).
        $widen = database_path('migrations/2026_11_22_000001_widen_local_money_columns.php');
        $this->assertFileExists($widen);
        $src = file_get_contents($widen);
        $this->assertStringContainsString("decimal('amount', 16, 4)", $src);
        $this->assertStringContainsString("decimal('total', 16, 4)", $src);
        // And the original narrow definitions still exist in the create migrations
        // (we never edit old migrations).
        $create = collect(glob(database_path('migrations/*.php')))
            ->first(fn ($f) => str_contains(file_get_contents($f), "create('payments'")
                && str_contains(file_get_contents($f), "decimal('amount'"));
        $this->assertStringContainsString("decimal('amount', 8, 2)", file_get_contents($create));
    }

    public function test_sale_orders_has_currency_snapshot_columns(): void
    {
        foreach (['currency_code', 'exchange_rate', 'total_usd', 'total_local', 'shipping_cost_local'] as $col) {
            $this->assertTrue(Schema::hasColumn('sale_orders', $col), "missing sale_orders.$col");
        }
    }

    public function test_payments_has_unique_sale_order_id(): void
    {
        // Unique index added via later migration; assert duplicate insert fails.
        $u = $this->auditUser();
        $order = $this->auditOrder($u);
        $this->expectException(\Illuminate\Database\QueryException::class);
        \App\Models\Payment::create([
            'sale_order_id' => $order->id,
            'payment_method_id' => \App\Models\PaymentMethod::first()->id,
            'amount' => 1, 'status' => 'pending',
        ]);
    }

    public function test_cart_items_unique_cart_variant(): void
    {
        $cols = Schema::getIndexes('cart_items');
        $hasUnique = collect($cols)->contains(fn ($i) =>
            ($i['unique'] ?? false) && in_array('cart_id', $i['columns']) && in_array('product_variant_id', $i['columns']));
        $this->assertTrue($hasUnique, 'M-2: no unique index on (cart_id, product_variant_id)');
    }

    public function test_users_email_phone_unique_despite_soft_deletes(): void
    {
        // users.email/phone are plain UNIQUE — a soft-deleted user's email stays
        // reserved forever (no partial index WHERE deleted_at IS NULL).
        $u = $this->auditUser(['email' => 'gone@example.com']);
        $u->delete(); // soft
        $this->expectException(\Illuminate\Database\QueryException::class);
        $this->auditUser(['email' => 'gone@example.com']);
    }

    public function test_addresses_have_no_snapshot_on_orders(): void
    {
        // Finding M-1 (Step-1 claim 9): orders reference address_id only;
        // editing an address mutates historical orders.
        $this->assertFalse(Schema::hasColumn('sale_orders', 'address_snapshot'));
        $this->assertFalse(Schema::hasColumn('sale_orders', 'address_line'));
    }
}
