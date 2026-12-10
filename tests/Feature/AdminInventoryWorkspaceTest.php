<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminInventoryWorkspaceTest extends TestCase
{
    use RefreshDatabase;

    public function test_inventory_search_returns_the_primary_image_and_keeps_status_and_branch_filters(): void
    {
        [$product, $available, $empty] = $this->catalog();
        $product->productImages()->create(['path' => 'secondary.jpg', 'is_primary' => false]);
        $product->productImages()->create(['path' => 'primary.jpg', 'is_primary' => true]);
        $scope = Store::where('slug', Store::DEFAULT_SLUG)->sole();
        $scope->branches()->create(['slug' => 'extra', 'name' => 'Extra']);
        $this->postJson('/api/Admininventory', ['product_variant_id' => $available, 'quantity' => 6])->assertCreated();
        $this->postJson('/api/Admininventory', ['product_variant_id' => $empty, 'quantity' => 0])->assertCreated();
        $this->postJson('/api/Admininventory', ['product_variant_id' => $empty, 'quantity' => 4], ['X-Branch' => 'extra'])->assertCreated();

        $this->getJson('/api/Admininventory?'.http_build_query(['filter' => ['search' => 'رف', 'stock_status' => 'out_of_stock']]))
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.productvariant.sku', 'AR-OFFICE-B')
            ->assertJsonPath('data.0.productvariant.product.id', $product->id)
            ->assertJsonPath('data.0.productvariant.product.image_url', Storage::disk('public')->url('primary.jpg'));
        $this->getJson('/api/Admininventory?'.http_build_query(['filter' => ['search' => 'office-b', 'stock_status' => 'in_stock']]), ['X-Branch' => 'extra'])
            ->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.quantity', 4);
        $this->getJson('/api/Admininventory?'.http_build_query(['filter' => ['stock_status' => 'low']]))->assertUnprocessable();
    }

    public function test_absolute_stock_edits_can_detect_stale_quantities_and_issuance_cannot_overdraw(): void
    {
        [, $variant] = $this->catalog();
        $stock = $this->postJson('/api/Admininventory', ['product_variant_id' => $variant, 'quantity' => 5])
            ->assertCreated()->json('inventory.id');
        $this->postJson('/api/Admininventory', ['product_variant_id' => $variant, 'quantity' => 2])->assertCreated()
            ->assertJsonPath('inventory.quantity', 7);
        $this->putJson("/api/Admininventory/{$stock}", ['quantity' => 12, 'expected_quantity' => 5])->assertConflict();
        $this->putJson("/api/Admininventory/{$stock}", ['quantity' => 12, 'expected_quantity' => 7])->assertOk();
        $this->putJson('/api/Admininventory', ['product_variant_id' => $variant, 'quantity' => 13])->assertUnprocessable();
        $this->getJson("/api/Admininventory/{$stock}")->assertOk()->assertJsonPath('quantity', 12);
    }

    private function catalog(): array
    {
        $owner = User::factory()->create();
        $owner->assignRole(Role::findOrCreate('super_admin', 'web'));
        Sanctum::actingAs($owner);
        $category = Category::create(['name' => 'Storage']);
        $brand = Brand::create(['name' => 'Office', 'description' => 'Office supplies']);
        $product = Product::create(['name' => 'رف Office', 'category_id' => $category->id, 'brand_id' => $brand->id]);
        $available = $product->productVariants()->create(['sku' => 'AR-OFFICE-A', 'price' => '29.00']);
        $empty = $product->productVariants()->create(['sku' => 'AR-OFFICE-B', 'price' => '29.00']);

        return [$product, $available->id, $empty->id];
    }
}
