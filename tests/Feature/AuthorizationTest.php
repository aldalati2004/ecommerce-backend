<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Brand;
use App\Models\Cart;
use App\Models\CartItems;
use App\Models\Category;
use App\Models\Invoices;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\productVariant;
use App\Models\SaleOrders;
use App\Models\ShippingMethods;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class AuthorizationTest extends TestCase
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

    private function makeVariant(): productVariant
    {
        $category = Category::create(['name' => 'Cat'.uniqid(), 'description' => null]);
        $brand = Brand::create(['name' => 'Brand'.uniqid(), 'description' => 'desc']);
        $product = Product::create([
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'name' => 'Product',
            'is_active' => true,
        ]);

        return productVariant::create([
            'product_id' => $product->id,
            'sku' => 'SKU-'.uniqid(),
            'price' => 50,
        ]);
    }

    private function makeOrder(User $user, bool $withInvoice = true, bool $withPayment = false, bool $collected = false): SaleOrders
    {
        $shipping = ShippingMethods::firstOrCreate(
            ['name' => 'Standard'],
            ['cost' => 10, 'estimated_days' => 3]
        );
        $order = SaleOrders::create([
            'user_id' => $user->id,
            'address_id' => $this->makeAddress($user)->id,
            'shipping_method_id' => $shipping->id,
            'status' => $collected ? 'paid' : 'pending',
            'shipping_cost' => 10,
            'total' => 100,
        ]);

        if ($withInvoice) {
            Invoices::create([
                'sale_order_id' => $order->id,
                'invoice_number' => 'INV-'.$order->id,
                'issued_at' => now(),
            ]);
        }

        if ($withPayment || $collected) {
            $method = PaymentMethod::firstOrCreate(['name' => 'Cash'], ['description' => null]);
            Payment::create([
                'sale_order_id' => $order->id,
                'payment_method_id' => $method->id,
                'amount' => 100,
                'status' => $collected ? 'paid' : 'pending',
                'paid_at' => $collected ? now() : null,
            ]);
        }

        return $order;
    }

    public function test_user_cannot_update_another_users_address(): void
    {
        $userA = $this->makeUser();
        $userB = $this->makeUser();
        $addressB = $this->makeAddress($userB);

        Sanctum::actingAs($userA);

        $this->putJson("/api/addressuser/{$addressB->id}", ['city' => 'Hacked'])
            ->assertNotFound();

        $this->assertEquals('city', $addressB->fresh()->city);
    }

    public function test_user_cannot_delete_another_users_address(): void
    {
        $userA = $this->makeUser();
        $userB = $this->makeUser();
        $addressB = $this->makeAddress($userB);

        Sanctum::actingAs($userA);

        $this->deleteJson("/api/addressuser/{$addressB->id}")->assertNotFound();
        $this->assertNotNull($addressB->fresh());
    }

    public function test_user_can_update_own_address(): void
    {
        $user = $this->makeUser();
        $address = $this->makeAddress($user);

        Sanctum::actingAs($user);

        $this->putJson("/api/addressuser/{$address->id}", ['city' => 'NewCity'])
            ->assertOk();
        $this->assertEquals('NewCity', $address->fresh()->city);
    }

    public function test_user_cannot_show_another_users_invoice(): void
    {
        $userA = $this->makeUser();
        $userB = $this->makeUser();
        $orderB = $this->makeOrder($userB, collected: true);
        $invoiceB = Invoices::where('sale_order_id', $orderB->id)->first();

        Sanctum::actingAs($userA);

        $this->getJson("/api/invoices/{$invoiceB->id}")->assertNotFound();
    }

    public function test_user_can_show_own_invoice(): void
    {
        $user = $this->makeUser();
        $order = $this->makeOrder($user, collected: true);
        $invoice = Invoices::where('sale_order_id', $order->id)->first();

        Sanctum::actingAs($user);

        $response = $this->getJson("/api/invoices/{$invoice->id}");
        $response->assertOk();
        $this->assertEquals($invoice->id, $response->json('id'));
        $this->assertEquals('INV-'.$order->id, $response->json('invoice_number'));
    }

    public function test_user_payments_only_include_own_orders(): void
    {
        $userA = $this->makeUser();
        $userB = $this->makeUser();
        $orderA = $this->makeOrder($userA, withPayment: true);
        $this->makeOrder($userB, withPayment: true);

        Sanctum::actingAs($userA);

        $response = $this->getJson('/api/paymentuser');
        $response->assertOk();
        $this->assertCount(1, $response->json('payment'));
        $this->assertEquals($orderA->id, $response->json('payment.0.sale_order_id'));
    }

    public function test_admin_invoice_routes_require_permission(): void
    {
        $user = $this->makeUser();
        Sanctum::actingAs($user);

        $this->getJson('/api/Admininvoices')->assertForbidden();
        $this->getJson('/api/Admininvoices/1')->assertForbidden();
    }

    public function test_admin_with_permission_can_list_and_show_invoices(): void
    {
        Permission::firstOrCreate(['name' => 'view invoices', 'guard_name' => 'web']);
        $admin = $this->makeUser();
        $admin->givePermissionTo('view invoices');
        $order = $this->makeOrder($this->makeUser());
        $invoice = Invoices::where('sale_order_id', $order->id)->first();

        Sanctum::actingAs($admin);

        $this->getJson('/api/Admininvoices')->assertOk();
        $this->getJson("/api/Admininvoices/{$invoice->id}")
            ->assertOk()
            ->assertJsonPath('id', $invoice->id);
    }

    public function test_user_cannot_create_payment_for_another_users_order(): void
    {
        $userA = $this->makeUser();
        $userB = $this->makeUser();
        $method = PaymentMethod::firstOrCreate(['name' => 'Cash'], ['is_active' => true]);
        $orderB = $this->makeOrder($userB);

        Sanctum::actingAs($userA);

        $this->postJson('/api/paymentuser', [
            'sale_order_id' => $orderB->id,
            'payment_method_id' => $method->id,
            'amount' => 10,
        ])->assertNotFound();

        $this->assertDatabaseMissing('payments', ['sale_order_id' => $orderB->id]);
    }

    public function test_user_cannot_update_item_in_another_users_cart(): void
    {
        $userA = $this->makeUser();
        $userB = $this->makeUser();
        $variant = $this->makeVariant();
        $cartB = Cart::create(['user_id' => $userB->id]);
        $itemB = CartItems::create([
            'cart_id' => $cartB->id,
            'product_variant_id' => $variant->id,
            'quantity' => 2,
        ]);
        Cart::create(['user_id' => $userA->id]);

        Sanctum::actingAs($userA);

        $this->putJson("/api/Cartuser/{$itemB->id}", ['quantity' => 5])
            ->assertNotFound();
        $this->assertEquals(2, $itemB->fresh()->quantity);
    }

    public function test_user_cannot_delete_item_from_another_users_cart(): void
    {
        $userA = $this->makeUser();
        $userB = $this->makeUser();
        $variant = $this->makeVariant();
        $cartB = Cart::create(['user_id' => $userB->id]);
        CartItems::create([
            'cart_id' => $cartB->id,
            'product_variant_id' => $variant->id,
            'quantity' => 2,
        ]);
        Cart::create(['user_id' => $userA->id]);

        Sanctum::actingAs($userA);

        $this->deleteJson("/api/Cartuser/{$variant->id}")->assertNotFound();
        $this->assertEquals(1, CartItems::count());
    }

    public function test_user_invoice_index_only_lists_own_invoices(): void
    {
        $userA = $this->makeUser();
        $userB = $this->makeUser();
        $paid = $this->makeOrder($userA, collected: true);
        $this->makeOrder($userA);
        $this->makeOrder($userB, collected: true);
        $this->makeOrder($userB, collected: true);

        Sanctum::actingAs($userA);

        $response = $this->getJson('/api/invoices');
        $response->assertOk();
        $response->assertJsonCount(1)->assertJsonPath('0.sale_order_id', $paid->id);
    }

    public function test_admin_invoice_show_returns_404_for_missing_invoice(): void
    {
        Permission::firstOrCreate(['name' => 'view invoices', 'guard_name' => 'web']);
        $admin = $this->makeUser();
        $admin->givePermissionTo('view invoices');

        Sanctum::actingAs($admin);

        $this->getJson('/api/Admininvoices/999999')->assertNotFound();
    }

    public function test_my_order_show_returns_own_order_and_404_for_others(): void
    {
        $user = $this->makeUser();
        $order = $this->makeOrder($user);
        Sanctum::actingAs($user);

        $this->getJson("/api/my-orders/{$order->id}")->assertOk();

        $other = $this->makeUser();
        Sanctum::actingAs($other);
        $this->getJson("/api/my-orders/{$order->id}")->assertNotFound();
    }

    public function test_admin_cannot_cancel_order_without_permission(): void
    {
        $admin = $this->makeUser();
        Sanctum::actingAs($admin);
        $order = $this->makeOrder($this->makeUser());

        $this->patchJson("/api/saleOrder/{$order->id}/cancel")->assertForbidden();
        $this->assertEquals('pending', $order->fresh()->status);
    }

    public function test_admin_can_cancel_order_with_permission(): void
    {
        Permission::firstOrCreate(['name' => 'update saleOrder', 'guard_name' => 'web']);
        $admin = $this->makeUser();
        $admin->givePermissionTo('update saleOrder');
        $order = $this->makeOrder($this->makeUser());

        Sanctum::actingAs($admin);

        $this->patchJson("/api/saleOrder/{$order->id}/cancel")->assertOk();
        $this->assertEquals('cancelled', $order->fresh()->status);

        $this->patchJson("/api/saleOrder/{$order->id}/cancel")->assertStatus(422);
    }
}
