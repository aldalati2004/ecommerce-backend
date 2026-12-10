<?php

namespace Tests\Feature;

use App\Domain\Currency\CurrencyRepository;
use App\Models\Address;
use App\Models\Brand;
use App\Models\Cart;
use App\Models\CartItems;
use App\Models\Category;
use App\Models\Currency;
use App\Models\inventory;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\productVariant;
use App\Models\SaleOrders;
use App\Models\ShippingMethods;
use App\Models\User;
use Database\Seeders\CurrencySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class CurrencySystemTest extends TestCase
{
    use RefreshDatabase;

    private function seedCurrencies(): void
    {
        $this->seed(CurrencySeeder::class);
    }

    private function makeUser(): User
    {
        return User::create([
            'f_name' => 'Test',
            'l_name' => 'User',
            'email' => 'user'.uniqid().'@example.com',
            'password' => 'password',
        ]);
    }

    private function makeVariant(float $price = 100): productVariant
    {
        $category = Category::create(['name' => 'Cat'.uniqid(), 'description' => null]);
        $brand = Brand::create(['name' => 'Brand'.uniqid(), 'description' => 'desc']);
        $product = Product::create([
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'name' => 'Product',
            'is_active' => true,
        ]);
        $variant = productVariant::create([
            'product_id' => $product->id,
            'sku' => 'SKU-'.uniqid(),
            'price' => $price,
        ]);
        inventory::create(['product_variant_id' => $variant->id, 'quantity' => 50]);

        return $variant;
    }

    public function test_public_can_list_active_currencies(): void
    {
        $this->seedCurrencies();

        $response = $this->getJson('/api/currencies');

        $response->assertOk();
        $codes = collect($response->json('data'))->pluck('code');
        $this->assertContains('USD', $codes);
        $this->assertContains('EUR', $codes);
        $this->assertContains('SYP', $codes);
    }

    public function test_currency_header_converts_public_price(): void
    {
        $this->seedCurrencies();
        $this->makeVariant(100);

        $response = $this->getJson('/api/publicproductVariants', ['X-Currency' => 'EUR']);

        $response->assertOk();
        $item = $response->json('data.0');
        $this->assertEquals('EUR', $item['currency']);
        $this->assertEquals(92.0, $item['price_money']['local']['amount']);
        $this->assertEquals('EUR', $item['price_money']['local']['currency']);
    }

    public function test_invalid_currency_falls_back_to_usd(): void
    {
        $this->seedCurrencies();
        $this->makeVariant(100);

        $response = $this->getJson('/api/publicproductVariants', ['X-Currency' => 'XXX']);

        $response->assertOk();
        $item = $response->json('data.0');
        $this->assertEquals('USD', $item['currency']);
        $this->assertEquals(100.0, $item['price_money']['local']['amount']);
    }

    public function test_inactive_currency_falls_back_to_usd(): void
    {
        $this->seedCurrencies();
        Currency::where('code', 'EUR')->update(['is_active' => false]);
        app(CurrencyRepository::class)->flush();
        $this->makeVariant(100);

        $response = $this->getJson('/api/publicproductVariants', ['X-Currency' => 'EUR']);

        $item = $response->json('data.0');
        $this->assertEquals('USD', $item['currency']);
    }

    public function test_admin_can_create_currency_and_update_rate_with_history(): void
    {
        $this->seedCurrencies();
        Permission::firstOrCreate(['name' => 'view currencies', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'manage currencies', 'guard_name' => 'web']);
        $admin = $this->makeUser();
        $admin->givePermissionTo(['view currencies', 'manage currencies']);
        Sanctum::actingAs($admin);

        $create = $this->postJson('/api/Admincurrencies', [
            'code' => 'gbp',
            'name' => 'British Pound',
            'rate' => 0.79,
        ]);
        $create->assertCreated();
        $this->assertEquals('GBP', $create->json('currency.code'));

        $id = $create->json('currency.id');

        $update = $this->putJson("/api/Admincurrencies/{$id}", ['rate' => 0.81]);
        $update->assertOk();

        $this->assertDatabaseHas('exchange_rate_histories', [
            'currency_id' => $id,
            'old_rate' => 0.79,
            'new_rate' => 0.81,
            'changed_by' => $admin->id,
        ]);
    }

    public function test_base_currency_cannot_be_deleted(): void
    {
        $this->seedCurrencies();
        Permission::firstOrCreate(['name' => 'view currencies', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'manage currencies', 'guard_name' => 'web']);
        $admin = $this->makeUser();
        $admin->givePermissionTo(['view currencies', 'manage currencies']);
        Sanctum::actingAs($admin);

        $usd = Currency::where('code', 'USD')->first();

        $this->deleteJson("/api/Admincurrencies/{$usd->id}")->assertStatus(422);
        $this->assertNotNull($usd->fresh());
    }

    public function test_checkout_stores_currency_snapshot(): void
    {
        $this->seedCurrencies();
        Currency::where('code', 'SYP')->update(['rate' => 10000]);
        app(CurrencyRepository::class)->flush();

        $user = $this->makeUser();
        $address = Address::create([
            'user_id' => $user->id,
            'address_line' => 'line',
            'city' => 'city',
            'country' => 'country',
            'postal_code' => '0000',
        ]);
        $variant = $this->makeVariant(50);
        $shipping = ShippingMethods::create([
            'name' => 'Standard',
            'cost' => 10,
            'estimated_days' => 3,
        ]);
        PaymentMethod::firstOrCreate(['name' => 'Cash'], ['description' => null]);

        $cart = Cart::create(['user_id' => $user->id]);
        CartItems::create([
            'cart_id' => $cart->id,
            'product_variant_id' => $variant->id,
            'quantity' => 2,
        ]);

        Sanctum::actingAs($user);

        $response = $this->postJson('/api/saleOrder', [
            'address_id' => $address->id,
            'shipping_method_id' => $shipping->id,
        ], ['X-Currency' => 'SYP']);

        $response->assertOk();
        $order = SaleOrders::latest('id')->first();

        $this->assertEquals('SYP', $order->currency_code);
        $this->assertEquals(10000.0, (float) $order->exchange_rate);
        $this->assertEquals(110.0, (float) $order->total_usd);
        $this->assertEquals(1100000.0, (float) $order->total_local);
        $this->assertEquals(100000.0, (float) $order->shipping_cost_local);

        $payment = $order->payment;
        $this->assertEquals('SYP', $payment->currency_code);
        $this->assertEquals(1100000.0, (float) $payment->amount);
        $this->assertEquals(110.0, (float) $payment->amount_usd);

        $item = $order->sale_order_items()->first();
        $this->assertEquals('SYP', $item->currency_code);
        $this->assertEquals(500000.0, (float) $item->unit_price_local);
        $this->assertEquals(50.0, (float) $item->unit_price);
    }

    public function test_cart_shows_converted_prices(): void
    {
        $this->seedCurrencies();
        $user = $this->makeUser();
        $variant = $this->makeVariant(40);

        $cart = Cart::create(['user_id' => $user->id]);
        CartItems::create([
            'cart_id' => $cart->id,
            'product_variant_id' => $variant->id,
            'quantity' => 3,
        ]);

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/Cartuser', ['X-Currency' => 'EUR']);

        $response->assertOk();
        $item = $response->json('data.items.0');
        $this->assertEquals('36.80', $item['unit_price']['amount']);
        $this->assertEquals('EUR', $item['unit_price']['currency']);
        $this->assertEquals('110.40', $item['line_total']['amount']);
        $this->assertEquals('110.40', $response->json('data.summary.total.amount'));
        $this->assertEquals('EUR', $response->json('data.currency'));
    }
}
