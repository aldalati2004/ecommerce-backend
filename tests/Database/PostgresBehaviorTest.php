<?php

namespace Tests\Database;

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Audit\Support\AuditFixtures;
use Tests\TestCase;

class PostgresBehaviorTest extends TestCase
{
    use AuditFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('Requires native PostgreSQL ILIKE and NUMERIC behavior.');
        }
    }

    public function test_admin_cart_search_uses_case_insensitive_postgres_filtering(): void
    {
        [$variant] = $this->auditVariant();
        $matching = $this->auditCart($this->auditUser(['f_name' => 'Case Sensitive Fixture']), $variant, 1);
        $this->auditCart($this->auditUser(['f_name' => 'Unrelated Fixture']), $variant, 1);
        $this->asUser($this->auditAdmin(['view carts']));

        $this->getJson('/api/CartAdmin?filter[search]=case%20sensitive')->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.cart_id', $matching->id);
    }

    public function test_numeric_amount_precision_is_enforced_by_postgres(): void
    {
        $payment = $this->auditOrder($this->auditUser())->payment;
        $payment->update(['amount' => '999999999999.9999']);
        $this->assertSame('999999999999.9999', $payment->fresh()->amount);

        $this->expectException(QueryException::class);
        $this->expectExceptionCode('22003');
        $payment->update(['amount' => '1000000000000.0000']);
    }
}
