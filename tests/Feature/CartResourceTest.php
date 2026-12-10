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
use App\Models\ProductImages;
use App\Models\productVariant;
use App\Models\SaleOrders;
use App\Models\ShippingMethods;
use App\Models\Specification;
use App\Models\User;
use App\Models\VariantSpecifications;
use Database\Seeders\CurrencySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CartResourceTest extends TestCase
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

    private function makeVariant(float $price = 50, int $stock = 10): array
    {
        $category = Category::create(['name' => 'Cat'.uniqid(), 'description' => null]);
        $brand = Brand::create(['name' => 'Brand'.uniqid(), 'description' => 'desc']);
        $product = Product::create([
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'name' => 'Product '.uniqid(),
            'is_active' => true,
        ]);
        ProductImages::create(['product_id' => $product->id, 'path' => 'img.jpg', 'is_primary' => true]);
        $spec = Specification::create(['name' => 'Storage-'.uniqid()]);
        $variant = productVariant::create([
            'product_id' => $product->id,
            'sku' => 'SKU-'.uniqid(),
            'price' => $price,
        ]);
        VariantSpecifications::create([
            'product_variant_id' => $variant->id,
            'specification_id' => $spec->id,
            'value' => '256GB',
        ]);
        $inv = inventory::create(['product_variant_id' => $variant->id, 'quantity' => $stock]);

        return [$variant, $product, $inv];
    }

    private function cartWith(User $user, productVariant $variant, int $qty): Cart
    {
        $cart = Cart::create(['user_id' => $user->id]);
        CartItems::create([
            'cart_id' => $cart->id,
            'product_variant_id' => $variant->id,
            'quantity' => $qty,
        ]);

        return $cart;
    }

    public function test_empty_cart_returns_zeroed_shape(): void
    {
        $this->seed(CurrencySeeder::class);
        $user = $this->makeUser();
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/Cartuser');

        $response->assertOk();
        $data = $response->json('data');
        $this->assertNull($data['id']);
        $this->assertSame(0, $data['item_count']);
        $this->assertSame([], $data['items']);
        $this->assertSame('0.00', $data['summary']['total']['amount']);
        $this->assertSame([], $data['warnings']);
    }

    public function test_cart_item_and_summary_shape(): void
    {
        $this->seed(CurrencySeeder::class);
        Currency::where('code', 'SYP')->update(['rate' => 100]);
        app(CurrencyRepository::class)->flush();

        $user = $this->makeUser();
        [$variant] = $this->makeVariant(50, 10);
        $cart = $this->cartWith($user, $variant, 2);
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/Cartuser', ['X-Currency' => 'SYP']);
        $response->assertOk();

        $item = $response->json('data.items.0');
        $this->assertSame($cart->cartitems()->sole()->id, $item['id']);
        $this->assertSame(2, $item['quantity']);
        $this->assertSame(10, $item['max_quantity']);
        $this->assertSame('5000', $item['unit_price']['amount']);
        $this->assertSame('SYP', $item['unit_price']['currency']);
        $this->assertSame('10000', $item['line_total']['amount']);
        $this->assertSame('50.00', $item['unit_price']['base']['amount']);
        $this->assertSame('USD', $item['unit_price']['base']['currency']);
        $this->assertSame('100.00', $item['line_total']['base']['amount']);
        $this->assertStringStartsWith('Storage-', $item['variant']['options'][0]['name']);
        $this->assertSame('256GB', $item['variant']['options'][0]['value']);
        $this->assertTrue($item['variant']['stock']['in_stock']);
        $this->assertNotNull($item['product']['image_url']);
        $this->assertSame([], $item['issues']);

        // currency code shown exactly once in formatted
        $this->assertSame('10,000 SYP', $item['line_total']['formatted']);
        $this->assertSame('$100.00', $item['line_total']['base']['formatted']);

        $this->assertSame(1, $response->json('data.item_count'));
        $this->assertSame(2, $response->json('data.total_quantity'));
        $this->assertSame('10000', $response->json('data.summary.subtotal.amount'));
        $this->assertSame('10000', $response->json('data.summary.total.amount'));
        $this->assertNull($response->json('data.summary.shipping'));
        $this->assertNull($response->json('data.summary.tax'));
    }

    public function test_out_of_stock_and_quantity_exceeds_stock_issues(): void
    {
        $this->seed(CurrencySeeder::class);
        $user = $this->makeUser();
        [$v1, , $inv1] = $this->makeVariant(50, 0);
        [$v2, , $inv2] = $this->makeVariant(50, 3);
        $cart = Cart::create(['user_id' => $user->id]);
        CartItems::create(['cart_id' => $cart->id, 'product_variant_id' => $v1->id, 'quantity' => 1]);
        CartItems::create(['cart_id' => $cart->id, 'product_variant_id' => $v2->id, 'quantity' => 5]);
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/Cartuser');
        $response->assertOk();

        $items = $response->json('data.items');
        $this->assertSame('out_of_stock', $items[0]['issues'][0]['code']);
        $this->assertSame(0, $items[0]['max_quantity']);
        $this->assertFalse($items[0]['variant']['stock']['in_stock']);
        $this->assertSame('quantity_exceeds_stock', $items[1]['issues'][0]['code']);
        $this->assertNotEmpty($response->json('data.warnings'));
    }

    public function test_deleted_variant_returns_unavailable_not_500(): void
    {
        $this->seed(CurrencySeeder::class);
        $user = $this->makeUser();
        [$variant] = $this->makeVariant(50, 10);
        $this->cartWith($user, $variant, 1);
        $variant->delete();
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/Cartuser');
        $response->assertOk();

        $item = $response->json('data.items.0');
        $this->assertSame('unavailable', $item['issues'][0]['code']);
        $this->assertNull($item['variant']);
        $this->assertNull($item['product']);
        $this->assertNull($item['max_quantity']);
    }

    public function test_arabic_locale_formats_digits(): void
    {
        $this->seed(CurrencySeeder::class);
        $user = $this->makeUser();
        [$variant] = $this->makeVariant(50, 10);
        $this->cartWith($user, $variant, 1);
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/Cartuser', ['X-Locale' => 'ar']);
        $response->assertOk();

        $formatted = $response->json('data.items.0.line_total.formatted');
        $this->assertStringContainsString('USD', $formatted);
        $this->assertDoesNotMatchRegularExpression('/\d/', $formatted);
    }

    public function test_line_totals_add_up_to_subtotal(): void
    {
        $this->seed(CurrencySeeder::class);
        $user = $this->makeUser();
        [$v1] = $this->makeVariant(33.33, 10);
        [$v2] = $this->makeVariant(17.77, 10);
        $cart = Cart::create(['user_id' => $user->id]);
        CartItems::create(['cart_id' => $cart->id, 'product_variant_id' => $v1->id, 'quantity' => 3]);
        CartItems::create(['cart_id' => $cart->id, 'product_variant_id' => $v2->id, 'quantity' => 2]);
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/Cartuser', ['X-Currency' => 'EUR']);
        $response->assertOk();

        $sum = collect($response->json('data.items'))->sum(fn ($i) => (float) $i['line_total']['amount']);
        $subtotal = (float) $response->json('data.summary.subtotal.amount');
        $this->assertEqualsWithDelta($sum, $subtotal, 0.001);
        $this->assertEquals(
            $response->json('data.summary.subtotal.amount'),
            $response->json('data.summary.total.amount')
        );
    }

    public function test_cart_total_matches_checkout_total_for_same_cart(): void
    {
        $this->seed(CurrencySeeder::class);
        PaymentMethod::firstOrCreate(['name' => 'cash'], ['is_active' => true]);
        $user = $this->makeUser();
        [$variant] = $this->makeVariant(50, 10);
        $cart = $this->cartWith($user, $variant, 2);

        $address = Address::create([
            'user_id' => $user->id,
            'address_line' => 'line',
            'city' => 'city',
            'country' => 'country',
            'postal_code' => '0000',
        ]);
        $shipping = ShippingMethods::create([
            'name' => 'Free',
            'cost' => 0,
            'estimated_days' => 1,
        ]);

        Sanctum::actingAs($user);

        $cartResponse = $this->getJson('/api/Cartuser', ['X-Currency' => 'EUR']);
        $cartTotal = $cartResponse->json('data.summary.total.amount');

        $checkout = $this->postJson('/api/saleOrder', [
            'address_id' => $address->id,
            'shipping_method_id' => $shipping->id,
        ], ['X-Currency' => 'EUR']);
        $checkout->assertOk();

        $order = SaleOrders::latest('id')->first();
        // shipping cost = 0 -> order total is items-only, same as cart total
        $this->assertEqualsWithDelta(
            (float) $cartTotal,
            (float) $order->total_local,
            0.001
        );
    }

    public function test_cart_index_query_count_is_bounded(): void
    {
        $this->seed(CurrencySeeder::class);
        $user = $this->makeUser();
        [$v1] = $this->makeVariant(50, 10);
        [$v2] = $this->makeVariant(60, 10);
        $cart = Cart::create(['user_id' => $user->id]);
        CartItems::create(['cart_id' => $cart->id, 'product_variant_id' => $v1->id, 'quantity' => 1]);
        CartItems::create(['cart_id' => $cart->id, 'product_variant_id' => $v2->id, 'quantity' => 2]);
        Sanctum::actingAs($user);

        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson('/api/Cartuser')->assertOk();
        $queries = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertLessThanOrEqual(30, $queries);
    }
}
