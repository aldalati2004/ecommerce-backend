<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Brand;
use App\Models\Cart;
use App\Models\CartItems;
use App\Models\Category;
use App\Models\inventory;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\productVariant;
use App\Models\SaleOrderItem;
use App\Models\SaleOrders;
use App\Models\ShippingMethods;
use App\Models\User;
use Brick\Math\BigDecimal;
use Database\Seeders\CurrencySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class CheckoutInventoryTest extends TestCase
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

    private function makeVariant(int $stock = 10, float $price = 50): array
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
        $inv = inventory::create(['product_variant_id' => $variant->id, 'quantity' => $stock]);

        return [$variant, $inv];
    }

    private function makeAddress(User $user): Address
    {
        return Address::create([
            'user_id' => $user->id,
            'address_line' => 'line',
            'city' => 'city',
            'country' => 'country',
            'postal_code' => '0000',
        ]);
    }

    private function makeShipping(): ShippingMethods
    {
        return ShippingMethods::firstOrCreate(
            ['name' => 'Standard'],
            ['cost' => 10, 'estimated_days' => 3]
        );
    }

    private function checkoutPayload(User $user, int $quantity): array
    {
        $this->seed(CurrencySeeder::class);
        PaymentMethod::firstOrCreate(['name' => 'cash'], ['is_active' => true]);

        [$variant] = $this->makeVariant(10);
        $address = $this->makeAddress($user);
        $shipping = $this->makeShipping();

        $cart = Cart::create(['user_id' => $user->id]);
        CartItems::create([
            'cart_id' => $cart->id,
            'product_variant_id' => $variant->id,
            'quantity' => $quantity,
        ]);

        Sanctum::actingAs($user);

        return [
            'address_id' => $address->id,
            'shipping_method_id' => $shipping->id,
        ];
    }

    public function test_checkout_rejects_a_stale_quote_and_keeps_the_cart_until_the_new_amount_is_accepted(): void
    {
        $payload = $this->checkoutPayload($this->makeUser(), 2);
        $url = '/api/checkout/quote?shipping_method_id='.$payload['shipping_method_id'];
        $headers = ['X-Currency' => 'USD'];
        $quote = $this->getJson($url, $headers)->assertOk()
            ->assertJsonPath('total', '110.00')
            ->assertJsonPath('shipping', '10.00')
            ->assertJsonPath('currency_code', 'USD')
            ->json();
        $confirmation = [
            'expected_total' => $quote['total'],
            'expected_currency' => $quote['currency_code'],
        ];

        ShippingMethods::findOrFail($payload['shipping_method_id'])->update(['cost' => '12.00']);
        $this->postJson('/api/saleOrder', $payload + $confirmation, $headers)
            ->assertUnprocessable()->assertJsonValidationErrors('expected_total');
        $this->assertDatabaseCount('sale_orders', 0);
        $this->assertDatabaseCount('order_notifications', 0);
        $this->assertDatabaseCount('cart_items', 1);
        $this->assertDatabaseHas('inventories', ['quantity' => 10]);

        $newQuote = $this->getJson($url, $headers)->assertOk()->assertJsonPath('total', '112.00')->json();
        $result = $this->postJson('/api/saleOrder', $payload + [
            'expected_total' => $newQuote['total'],
            'expected_currency' => $newQuote['currency_code'],
        ], $headers)->assertOk()->json();

        $order = SaleOrders::findOrFail($result['order']['id']);
        $this->assertTrue(BigDecimal::of($newQuote['total'])->isEqualTo($order->payableAmount()));
        $this->getJson('/api/notifications')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.type', 'order_placed');
        $this->assertDatabaseCount('cart_items', 0);
        $this->assertDatabaseCount('invoices', 0);
    }

    public static function addressCheckouts(): iterable
    {
        yield 'cash' => ['/api/saleOrder'];
        yield 'Sham Cash' => ['/api/sham-cash/checkout'];
    }

    private function assertCheckoutUntouched(): void
    {
        foreach (['sale_orders', 'sale_order_items', 'payments', 'invoices', 'order_notifications'] as $table) {
            $this->assertDatabaseCount($table, 0);
        }
        $this->assertDatabaseCount('cart_items', 1);
        $this->assertSame(2, (int) CartItems::sole()->quantity);
        $this->assertSame(10, (int) inventory::sole()->quantity);
    }

    #[DataProvider('addressCheckouts')]
    public function test_checkout_blocks_same_address_edited_in_another_tab(string $path): void
    {
        $buyer = $this->makeUser();
        $payload = $this->checkoutPayload($buyer, 2);
        if ($path === '/api/sham-cash/checkout') {
            PaymentMethod::where('code', PaymentMethod::SHAM_CASH)->sole()
                ->forceFill(['is_active' => true, 'qr_path' => 'address-test.png'])->save();
        } else {
            $payload['payment_method_id'] = PaymentMethod::where('name', 'cash')->firstOrFail()->id;
        }
        $headers = ['X-Currency' => 'USD'];
        $url = '/api/checkout/quote?shipping_method_id='.$payload['shipping_method_id'].'&address_id='.$payload['address_id'];
        $quote = $this->getJson($url, $headers)->assertOk()->assertJsonPath('reviewed_address.city', 'city')->json();
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $quote['address_token']);
        $confirmation = $payload + [
            'expected_total' => $quote['total'], 'expected_currency' => $quote['currency_code'],
            'expected_address_token' => $quote['address_token'],
        ];
        $other = $this->makeAddress($buyer);
        $this->postJson($path, ['address_id' => $other->id] + $confirmation, $headers)
            ->assertUnprocessable()->assertJsonValidationErrors('expected_address_token');
        $this->assertCheckoutUntouched();
        $edit = '/api/addressuser/'.$payload['address_id'];
        foreach (['address_line' => 'New street', 'country' => 'New country', 'postal_code' => '0123', 'city' => 'Updated city'] as $field => $value) {
            $this->putJson($edit, [$field => $value])->assertOk();
            $this->postJson($path, $confirmation, $headers)
                ->assertUnprocessable()->assertJsonValidationErrors('expected_address_token');
            $this->assertCheckoutUntouched();
            if ($field !== 'city') {
                $this->putJson($edit, [$field => $quote['reviewed_address'][$field]])->assertOk();
            }
        }

        $new = $this->getJson($url, $headers)->assertOk()->assertJsonPath('reviewed_address.city', 'Updated city')->json();
        $this->assertNotSame($quote['address_token'], $new['address_token']);
        $confirmation['expected_address_token'] = $new['address_token'];
        $order = $this->postJson($path, $confirmation, $headers)->assertOk()->json('order.id');
        $this->assertDatabaseCount('payments', 1);
        $this->assertDatabaseCount('invoices', 0);
        $this->assertDatabaseCount('cart_items', 0);
        $this->assertSame(8, (int) inventory::sole()->quantity);
        $this->putJson($edit, ['city' => 'Later city'])->assertOk();
        $this->getJson('/api/my-orders/'.$order)->assertOk()->assertJsonPath('address.city', 'Updated city');
    }

    #[DataProvider('addressCheckouts')]
    public function test_deleted_or_foreign_address_cannot_be_reviewed_and_deleted_address_cannot_be_confirmed(string $path): void
    {
        $payload = $this->checkoutPayload($this->makeUser(), 2);
        $foreign = $this->makeAddress($this->makeUser());
        $url = '/api/checkout/quote?shipping_method_id='.$payload['shipping_method_id'];
        $this->getJson($url)->assertOk()->assertJsonMissingPath('address_token')->assertJsonMissingPath('reviewed_address');
        $this->getJson($url.'&address_id='.$foreign->id)->assertUnprocessable()->assertJsonValidationErrors('address_id');
        $url .= '&address_id='.$payload['address_id'];
        $token = $this->getJson($url)->assertOk()->json('address_token');
        $this->postJson($path, $payload + ['expected_address_token' => ''])
            ->assertUnprocessable()->assertJsonValidationErrors('expected_address_token');
        $this->deleteJson('/api/addressuser/'.$payload['address_id'])->assertOk();
        $this->getJson($url)->assertUnprocessable()->assertJsonValidationErrors('address_id');
        $this->postJson($path, $payload + ['expected_address_token' => $token])
            ->assertUnprocessable()->assertJsonValidationErrors('address_id');
        $this->assertCheckoutUntouched();
    }

    public function test_checkout_returns_422_for_empty_cart(): void
    {
        $this->seed(CurrencySeeder::class);
        PaymentMethod::firstOrCreate(['name' => 'cash'], ['is_active' => true]);
        $user = $this->makeUser();
        $address = $this->makeAddress($user);
        $shipping = $this->makeShipping();

        Sanctum::actingAs($user);

        $this->postJson('/api/saleOrder', [
            'address_id' => $address->id,
            'shipping_method_id' => $shipping->id,
        ])->assertStatus(422)
            ->assertJsonValidationErrors('cart');
    }

    public function test_checkout_returns_422_for_insufficient_stock(): void
    {
        [$variant, $inv] = $this->makeVariant(2);
        $inv->update(['quantity' => 2]);
        $user = $this->makeUser();
        $payload = $this->checkoutPayload($user, 5);
        // replace variant in cart with the low-stock one
        CartItems::query()->delete();
        $cart = Cart::where('user_id', $user->id)->first();
        CartItems::create([
            'cart_id' => $cart->id,
            'product_variant_id' => $variant->id,
            'quantity' => 5,
        ]);

        $this->postJson('/api/saleOrder', $payload)
            ->assertStatus(422)
            ->assertJsonValidationErrors('items');

        $this->assertEquals(2, $inv->fresh()->quantity);
    }

    public function test_checkout_returns_422_for_missing_inventory_record(): void
    {
        $user = $this->makeUser();
        $this->seed(CurrencySeeder::class);
        PaymentMethod::firstOrCreate(['name' => 'cash'], ['is_active' => true]);

        [$variant] = $this->makeVariant(10);
        inventory::where('product_variant_id', $variant->id)->delete();

        $address = $this->makeAddress($user);
        $shipping = $this->makeShipping();
        $cart = Cart::create(['user_id' => $user->id]);
        CartItems::create([
            'cart_id' => $cart->id,
            'product_variant_id' => $variant->id,
            'quantity' => 1,
        ]);

        Sanctum::actingAs($user);

        $this->postJson('/api/saleOrder', [
            'address_id' => $address->id,
            'shipping_method_id' => $shipping->id,
        ])->assertStatus(422)
            ->assertJsonValidationErrors('items');
    }

    public function test_checkout_returns_422_when_cart_variant_was_deleted(): void
    {
        $user = $this->makeUser();
        [$variant] = $this->makeVariant(10);
        $variant->delete(); // soft delete -> productVariants relation becomes null

        $this->seed(CurrencySeeder::class);
        PaymentMethod::firstOrCreate(['name' => 'cash'], ['is_active' => true]);
        $address = $this->makeAddress($user);
        $shipping = $this->makeShipping();
        $cart = Cart::create(['user_id' => $user->id]);
        CartItems::create([
            'cart_id' => $cart->id,
            'product_variant_id' => $variant->id,
            'quantity' => 1,
        ]);

        Sanctum::actingAs($user);

        $this->postJson('/api/saleOrder', [
            'address_id' => $address->id,
            'shipping_method_id' => $shipping->id,
        ])->assertStatus(422)
            ->assertJsonValidationErrors('cart');

        $this->assertEquals(0, SaleOrders::count());
    }

    public function test_cart_rejects_quantity_above_stock_on_add_and_update(): void
    {
        $user = $this->makeUser();
        [$variant, $inv] = $this->makeVariant(3);
        $this->seed(CurrencySeeder::class);

        Sanctum::actingAs($user);

        $this->postJson('/api/Cartuser', [
            'product_variant_id' => $variant->id,
            'quantity' => 5,
        ])->assertStatus(422);

        $this->postJson('/api/Cartuser', [
            'product_variant_id' => $variant->id,
            'quantity' => 3,
        ])->assertCreated();

        $cartItem = CartItems::first();
        $this->putJson("/api/Cartuser/{$cartItem->id}", ['quantity' => 4])
            ->assertStatus(422);

        $this->assertEquals(3, $inv->fresh()->quantity);
    }

    public function test_cart_concurrent_adds_cannot_exceed_stock(): void
    {
        // Concurrency-style: two sequential adds where each passes a naive
        // check would overflow; the locked re-check inside the transaction
        // must reject the second one.
        $user = $this->makeUser();
        [$variant, $inv] = $this->makeVariant(5);
        $this->seed(CurrencySeeder::class);

        Sanctum::actingAs($user);

        $this->postJson('/api/Cartuser', [
            'product_variant_id' => $variant->id,
            'quantity' => 4,
        ])->assertCreated();

        // second add of 2 would make cart total 6 > stock 5
        $this->postJson('/api/Cartuser', [
            'product_variant_id' => $variant->id,
            'quantity' => 2,
        ])->assertStatus(422)
            ->assertJsonPath('message', 'Insufficient stock');

        $this->assertEquals(4, CartItems::first()->quantity);
        $this->assertEquals(5, $inv->fresh()->quantity);
    }

    public function test_cancel_order_restores_inventory_once(): void
    {
        Permission::firstOrCreate(['name' => 'update saleOrder', 'guard_name' => 'web']);
        $admin = $this->makeUser();
        $admin->givePermissionTo('update saleOrder');

        $customer = $this->makeUser();
        [$variant, $inv] = $this->makeVariant(10);
        $inv->update(['quantity' => 7]); // stock after purchase of 3

        $order = SaleOrders::create([
            'user_id' => $customer->id,
            'address_id' => $this->makeAddress($customer)->id,
            'shipping_method_id' => $this->makeShipping()->id,
            'status' => 'pending',
            'shipping_cost' => 10,
            'total' => 160,
        ]);
        SaleOrderItem::create([
            'sale_order_id' => $order->id,
            'product_variant_id' => $variant->id,
            'product_name' => 'Product',
            'sku' => $variant->sku,
            'quantity' => 3,
            'unit_price' => 50,
        ]);

        Sanctum::actingAs($admin);

        $this->patchJson("/api/saleOrder/{$order->id}/cancel")->assertOk();
        $this->assertEquals('cancelled', $order->fresh()->status);
        $this->assertEquals(10, $inv->fresh()->quantity);

        // second cancel must not restore again
        $this->patchJson("/api/saleOrder/{$order->id}/cancel")->assertStatus(422);
        $this->assertEquals(10, $inv->fresh()->quantity);
    }
}
