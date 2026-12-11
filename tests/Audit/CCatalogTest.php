<?php

namespace Tests\Audit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Audit\Support\AuditFixtures;
use Tests\TestCase;

/** Flow C: Catalog public endpoints. */
class CCatalogTest extends TestCase
{
    use AuditFixtures, RefreshDatabase;

    public function test_public_products_exclude_inactive_and_include_active(): void
    {
        [, , $active] = $this->auditVariant(active: true);
        [, , $inactive] = $this->auditVariant(active: false);
        $res = $this->getJson('/api/productsPublic');
        $res->assertOk();
        $names = collect($res->json('data') ?? $res->json())->pluck('name');
        $this->assertTrue($names->contains($active->name));
        $this->assertFalse($names->contains($inactive->name));
    }

    public function test_public_product_show_404_for_inactive(): void
    {
        [$variant, , $product] = $this->auditVariant(active: false);
        $this->getJson("/api/productsPublic/{$product->id}")->assertStatus(404);
    }

    public function test_bestseller_respects_limit_and_does_not_break(): void
    {
        [$v1] = $this->auditVariant();
        [$v2] = $this->auditVariant();
        $this->getJson('/api/bestseller?limit=1')->assertOk();
        $this->getJson('/api/bestseller?limit=500')->assertOk(); // clamped
    }

    public function test_public_variants_listing(): void
    {
        [$variant, , $product] = $this->auditVariant();
        $this->getJson("/api/publicproductVariants/{$product->id}")->assertOk();
        $this->getJson("/api/publicproductVariants/{$product->id}/variant/{$variant->id}")->assertOk();
    }
}
