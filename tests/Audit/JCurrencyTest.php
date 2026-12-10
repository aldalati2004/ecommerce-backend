<?php

namespace Tests\Audit;

use App\Models\SaleOrders;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Audit\Support\AuditFixtures;
use Tests\TestCase;

/** Flow J: Currency — conversion, rounding, snapshot, rate changes. */
class JCurrencyTest extends TestCase
{
    use AuditFixtures, RefreshDatabase;

    public function test_order_snapshots_exchange_rate_at_checkout(): void
    {
        $user = $this->auditUser();
        [$variant] = $this->auditVariant(stock: 5, price: 100);
        $this->auditCart($user, $variant, 1);
        $address = $this->auditAddress($user);
        $shipping = $this->auditShipping(10);
        $this->auditSeedCurrency();
        $this->asUser($user);
        $this->withHeader('X-Currency', 'EUR')
            ->postJson('/api/saleOrder', [
                'address_id' => $address->id, 'shipping_method_id' => $shipping->id,
            ])->assertOk();
        $order = SaleOrders::first();
        $eurRate = (float) \App\Models\Currency::where('code', 'EUR')->value('rate');
        $this->assertSame('EUR', $order->currency_code);
        $this->assertEqualsWithDelta($eurRate, (float) $order->exchange_rate, 0.0001);
        // Change the rate afterwards — snapshot must NOT move.
        \App\Models\Currency::where('code', 'EUR')->update(['rate' => 999]);
        \Illuminate\Support\Facades\Cache::flush();
        $this->assertEqualsWithDelta($eurRate, (float) $order->fresh()->exchange_rate, 0.0001,
            'J-1: order exchange_rate changed after placement');
    }

    public function test_currency_list_public_endpoint(): void
    {
        $this->auditSeedCurrency();
        $res = $this->getJson('/api/currencies');
        $res->assertOk();
        $codes = collect($res->json('data') ?? $res->json())->pluck('code');
        $this->assertTrue($codes->contains('USD'));
    }

    public function test_unknown_currency_header_falls_back_safely(): void
    {
        $user = $this->auditUser();
        [$variant] = $this->auditVariant(stock: 5);
        $this->auditCart($user, $variant, 1);
        $address = $this->auditAddress($user);
        $shipping = $this->auditShipping();
        $this->auditSeedCurrency();
        $this->asUser($user);
        $res = $this->withHeader('X-Currency', 'XXX')
            ->postJson('/api/saleOrder', [
                'address_id' => $address->id, 'shipping_method_id' => $shipping->id,
            ]);
        // Expected: fall back to USD or 4xx — never 500.
        $this->assertNotSame(500, $res->status(), 'J-2: unknown currency caused 500');
    }
}
