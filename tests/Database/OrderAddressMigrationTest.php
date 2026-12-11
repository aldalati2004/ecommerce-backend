<?php

namespace Tests\Database;

use App\Domain\Orders\OrderAddressSnapshot;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\Audit\Support\AuditFixtures;
use Tests\TestCase;

class OrderAddressMigrationTest extends TestCase
{
    use AuditFixtures, RefreshDatabase;

    public function test_existing_and_soft_deleted_addresses_are_backfilled_without_using_a_foreign_address(): void
    {
        $migration = require database_path('migrations/2026_12_11_000001_snapshot_order_shipping_addresses.php');
        $this->assertTrue(Schema::hasColumn('sale_orders', 'address_snapshot'));
        $migration->down();
        $this->assertFalse(Schema::hasColumn('sale_orders', 'address_snapshot'));
        $customer = $this->auditUser();
        $address = $this->auditAddress($customer);
        $historical = $this->auditOrder($customer, ['address' => $address]);
        $foreign = $this->auditAddress($this->auditUser());
        $unknown = $this->auditOrder($customer, ['address' => $foreign]);
        $address->update(['city' => 'Available at backfill']);
        $address->delete();

        $migration->up();
        $this->assertSame('backfill_current_address', $historical->fresh()->address_snapshot['source']);
        $this->assertSame('Available at backfill', $historical->fresh()->address_snapshot['address']['city']);
        $this->assertNull($unknown->fresh()->address_snapshot);

        $saved = OrderAddressSnapshot::capture($address, 'checkout');
        $historical->forceFill(['address_snapshot' => $saved])->save();
        $address->forceFill(['city' => 'Changed after backfill'])->save();
        $migration->up();
        $this->assertSame($saved, $historical->fresh()->address_snapshot);
        $this->asUser($customer)->getJson("/api/my-orders/{$historical->id}")->assertOk()
            ->assertJsonPath('address.city', 'Available at backfill');
        $this->getJson("/api/my-orders/{$unknown->id}")->assertOk()->assertJsonPath('address', null)
            ->assertJsonMissingPath('address_snapshot');
    }
}
