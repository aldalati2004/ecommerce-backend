<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Brand;
use App\Models\Cart;
use App\Models\Category;
use App\Models\inventory;
use App\Models\Product;
use App\Models\ProductImages;
use App\Models\productVariant;
use App\Models\SaleOrderItem;
use App\Models\SaleOrders;
use App\Models\ShippingMethods;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class CatalogEndpointsTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(): User
    {
        return User::create([
            'f_name' => 'Test',
            'l_name' => 'User',
            'email' => 'user'.uniqid().'@example.com',
            'password' => 'password',
        ]);
    }

    private function makeProduct(): Product
    {
        $category = Category::create(['name' => 'Cat'.uniqid(), 'description' => null]);
        $brand = Brand::create(['name' => 'Brand'.uniqid(), 'description' => 'desc']);

        return Product::create([
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'name' => 'Product',
            'is_active' => true,
        ]);
    }

    public function test_product_images_by_product_returns_collection(): void
    {
        $product = $this->makeProduct();
        ProductImages::create(['product_id' => $product->id, 'path' => 'a.jpg', 'is_primary' => true]);
        ProductImages::create(['product_id' => $product->id, 'path' => 'b.jpg', 'is_primary' => false]);

        $response = $this->getJson("/api/productsImagePublic/{$product->id}");

        $response->assertOk();
        $this->assertCount(2, $response->json());
        $this->assertEquals('a.jpg', $response->json('0.path'));
    }

    public function test_product_variants_by_product_id_returns_variant(): void
    {
        $product = $this->makeProduct();
        $variant = productVariant::create([
            'product_id' => $product->id,
            'sku' => 'SKU-'.uniqid(),
            'price' => 50,
        ]);

        $response = $this->getJson("/api/publicproductVariants/{$product->id}");

        $response->assertOk();
        $this->assertEquals($variant->id, $response->json('id'));
    }

    public function test_stock_filter_respects_the_branch_and_filters_before_pagination(): void
    {
        $store = Store::where('slug', Store::DEFAULT_SLUG)->sole();
        $main = $store->branches()->where('slug', 'main')->sole();
        $empty = $store->branches()->create(['name' => 'Empty', 'slug' => 'empty']);
        $product = $this->makeProduct();

        for ($index = 1; $index <= 10; $index++) {
            $product->productVariants()->create(['sku' => 'EMPTY-'.$index, 'price' => '29.00']);
        }

        $available = $product->productVariants()->create(['sku' => 'AVAILABLE', 'price' => '29.00']);
        inventory::forceCreate([
            'store_id' => $store->id,
            'branch_id' => $main->id,
            'product_variant_id' => $available->id,
            'quantity' => 5,
        ]);
        inventory::forceCreate([
            'store_id' => $store->id,
            'branch_id' => $empty->id,
            'product_variant_id' => $available->id,
            'quantity' => 0,
        ]);

        $this->getJson('/api/publicproductVariants?sort=id')
            ->assertOk()->assertJsonCount(10, 'data')->assertJsonPath('meta.total', 11);
        $this->getJson('/api/publicproductVariants?in_stock=1&sort=id', ['X-Branch' => 'main'])
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $available->id)->assertJsonPath('data.0.available_quantity', 5);
        $this->getJson('/api/publicproductVariants?in_stock=1', ['X-Branch' => 'empty'])
            ->assertOk()->assertJsonCount(0, 'data')->assertJsonPath('meta.total', 0);

        ProductImages::create(['product_id' => $product->id, 'path' => 'side.jpg', 'is_primary' => false]);
        ProductImages::create(['product_id' => $product->id, 'path' => 'front.jpg', 'is_primary' => true]);
        $this->getJson('/api/publicproductVariants?has_inventory=1&include_images=1', ['X-Branch' => 'empty'])
            ->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.sku', 'AVAILABLE')
            ->assertJsonPath('data.0.available_quantity', 0)
            ->assertJsonPath('data.0.in_stock', false)
            ->assertJsonPath('data.0.product.image_url', fn ($url) => str_ends_with($url, '/front.jpg'))
            ->assertJsonPath('data.0.product.image_urls.0', fn ($url) => str_ends_with($url, '/front.jpg'))
            ->assertJsonPath('data.0.product.image_urls.1', fn ($url) => str_ends_with($url, '/side.jpg'));
        $this->getJson('/api/viewCategoryPublic?has_inventory=1', ['X-Branch' => 'empty'])
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $product->category_id);

        $otherProduct = $this->makeProduct();
        $otherVariant = $otherProduct->productVariants()->create(['sku' => 'OTHER-CATEGORY', 'price' => '49.00']);
        inventory::forceCreate([
            'store_id' => $store->id,
            'branch_id' => $main->id,
            'product_variant_id' => $otherVariant->id,
            'quantity' => 3,
        ]);
        $this->getJson('/api/viewCategoryPublic?in_stock=1', ['X-Branch' => 'main'])
            ->assertOk()->assertJsonCount(2, 'data')
            ->assertJsonFragment(['id' => $product->category_id])
            ->assertJsonFragment(['id' => $otherProduct->category_id]);
        $this->getJson('/api/viewCategoryPublic?in_stock=1', ['X-Branch' => 'empty'])
            ->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/publicproductVariants?in_stock=1&filter[category_id]='.$product->category_id, ['X-Branch' => 'main'])
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.sku', 'AVAILABLE');
    }

    public function test_bestseller_honors_limit_parameter(): void
    {
        $user = $this->makeUser();
        $shipping = ShippingMethods::firstOrCreate(
            ['name' => 'Standard'],
            ['cost' => 10, 'estimated_days' => 3]
        );
        $address = Address::create([
            'user_id' => $user->id,
            'address_line' => 'line',
            'city' => 'city',
            'country' => 'country',
            'postal_code' => '0000',
        ]);
        $order = SaleOrders::create([
            'user_id' => $user->id,
            'address_id' => $address->id,
            'shipping_method_id' => $shipping->id,
            'status' => 'delivered',
            'shipping_cost' => 10,
            'total' => 100,
        ]);

        $variants = [];
        foreach ([5, 3, 1] as $i => $qtySeed) {
            $product = $this->makeProduct();
            $variant = productVariant::create([
                'product_id' => $product->id,
                'sku' => 'SKU-'.uniqid(),
                'price' => 10,
            ]);
            SaleOrderItem::create([
                'sale_order_id' => $order->id,
                'product_variant_id' => $variant->id,
                'product_name' => 'P',
                'sku' => $variant->sku,
                'quantity' => $qtySeed,
                'unit_price' => 10,
            ]);
            $variants[] = $variant;
        }

        $response = $this->getJson('/api/bestseller?limit=2');
        $response->assertOk();
        $this->assertCount(2, $response->json('best seller.data'));
        // highest quantity first
        $this->assertEquals($variants[0]->id, $response->json('best seller.data.0.product_variant_id'));

        $responseAll = $this->getJson('/api/bestseller');
        $this->assertCount(3, $responseAll->json('best seller.data'));
    }

    public function test_admin_cart_index_returns_paginated_collection(): void
    {
        Permission::firstOrCreate(['name' => 'view carts', 'guard_name' => 'web']);
        $admin = $this->makeUser();
        $admin->givePermissionTo('view carts');
        $customer = $this->makeUser();
        Cart::create(['user_id' => $customer->id]);

        Sanctum::actingAs($admin);

        $response = $this->getJson('/api/CartAdmin');

        $response->assertOk();
        $this->assertIsArray($response->json('data'));
        $this->assertEquals($customer->id, $response->json('data.0.user.id'));
    }
}
