<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\inventory;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\productVariant;
use App\Models\SaleOrders;
use App\Models\ShippingMethods;
use App\Models\Store;
use App\Models\User;
use Database\Seeders\CurrencySeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OrderFulfillmentTest extends TestCase
{
    use RefreshDatabase;

    private function fixture(bool $paid = false, bool $cash = true, int $quantity = 2, string $price = '50.00', string $total = '110.00', string $shippingCost = '10.00'): array
    {
        $this->seed([RolePermissionSeeder::class, CurrencySeeder::class]);
        $store = Store::where('slug', 'default')->firstOrFail();
        $branch = $store->branches()->where('slug', 'main')->firstOrFail();
        $manager = User::factory()->create()->assignRole('admin');
        $manager->forceFill(['store_id' => $store->id])->save();
        $store->forceFill(['manager_id' => $manager->id])->save();
        $cashier = User::factory()->create()->assignRole('store_staff');
        $cashier->forceFill(['store_id' => $store->id, 'branch_id' => $branch->id])->save();
        $buyer = User::factory()->create()->assignRole('user');
        $address = $buyer->address()->create([
            'address_line' => 'Test street', 'city' => 'Damascus', 'country' => 'Syria', 'postal_code' => '0000',
        ]);
        $category = Category::create(['name' => 'Accessories']);
        $brand = Brand::create(['name' => 'Store Brand', 'description' => 'Demo']);
        $product = Product::create([
            'category_id' => $category->id, 'brand_id' => $brand->id, 'name' => 'Headphones', 'is_active' => true,
        ]);
        $variant = productVariant::create(['product_id' => $product->id, 'sku' => 'HF-01', 'price' => $price]);
        $stock = inventory::create(['product_variant_id' => $variant->id, 'quantity' => 10 - $quantity]);
        $shipping = ShippingMethods::create(['name' => 'Standard', 'cost' => $shippingCost, 'estimated_days' => 2]);
        $method = PaymentMethod::firstOrCreate(['name' => $cash ? 'cash' : 'Bank Transfer'], ['is_active' => true]);
        $order = SaleOrders::create([
            'user_id' => $buyer->id, 'address_id' => $address->id, 'shipping_method_id' => $shipping->id,
            'status' => $paid ? 'paid' : 'pending', 'shipping_cost' => $shippingCost, 'shipping_cost_local' => $shippingCost,
            'total' => $total, 'total_local' => $total, 'currency_code' => 'USD',
        ]);
        $item = $order->sale_order_items()->create([
            'product_variant_id' => $variant->id, 'product_name' => $product->name, 'sku' => $variant->sku,
            'quantity' => $quantity, 'unit_price' => $price, 'unit_price_local' => $price, 'currency_code' => 'USD',
        ]);
        $payment = $order->payment()->create([
            'payment_method_id' => $method->id, 'payment_method_name' => $method->name, 'amount' => $total,
            'currency_code' => 'USD', 'status' => $paid ? 'paid' : 'pending',
        ]);
        if ($paid) {
            $order->issueInvoice();
        }

        return compact('manager', 'cashier', 'buyer', 'order', 'item', 'stock', 'payment', 'store');
    }

    public function test_paid_fulfillment_queue_contains_orders_until_they_are_shipped(): void
    {
        ['manager' => $manager, 'order' => $order] = $this->fixture(paid: true);
        Sanctum::actingAs($manager);
        $queue = '/api/saleOrder?'.http_build_query(['filter' => ['fulfillment' => 'paid_to_prepare']]);
        $this->getJson($queue)->assertOk()->assertJsonPath('total', 1)->assertJsonPath('data.0.id', $order->id);
        $order->shipment()->make()->forceFill(['status' => 'ready'])->save();
        $this->getJson($queue)->assertOk()->assertJsonPath('total', 1);
        $order->shipment()->firstOrFail()->forceFill(['status' => 'shipped'])->save();
        $this->getJson($queue)->assertOk()->assertJsonPath('total', 0);
    }

    public function test_cash_order_tracks_delivery_independently_of_collection(): void
    {
        ['manager' => $manager, 'cashier' => $cashier, 'buyer' => $buyer, 'order' => $order, 'item' => $item, 'payment' => $payment, 'store' => $store] = $this->fixture();
        $path = "/api/saleOrder/{$order->id}/shipment";
        $store->branches()->create(['name' => 'East', 'slug' => 'east']);

        Sanctum::actingAs($cashier);
        $this->patchJson($path, ['status' => 'ready'])->assertForbidden();
        Sanctum::actingAs($manager);
        $this->patchJson($path, ['status' => 'ready'], ['X-Branch' => 'east'])->assertNotFound();
        $this->patchJson($path, ['status' => 'delivered'])->assertUnprocessable();
        $this->patchJson($path, ['status' => 'ready'])->assertOk()->assertJsonPath('status', 'ready');
        $this->patchJson($path, ['status' => 'shipped'])->assertUnprocessable()->assertJsonValidationErrors('tracking_number');
        $this->patchJson($path, [
            'status' => 'shipped', 'carrier' => 'Delivery team', 'tracking_number' => 'ORDER-123',
            'estimated_delivery_date' => '2027-01-05',
        ])->assertOk()->assertJsonPath('estimated_delivery_date', '2027-01-05');
        $this->patchJson($path, ['status' => 'out_for_delivery'])->assertOk();
        $this->patchJson($path, ['status' => 'delivered'])->assertOk()->assertJsonPath('tracking_number', 'ORDER-123');
        $this->patchJson($path, ['status' => 'ready'])->assertUnprocessable();

        Sanctum::actingAs($buyer);
        $customerPath = "/api/my-orders/{$order->id}";
        $this->getJson($customerPath)->assertOk()->assertJsonPath('shipment_status', 'delivered')
            ->assertJsonPath('status', 'pending')->assertJsonPath('invoice', null);
        $this->patchJson($customerPath.'/cancel')->assertUnprocessable();
        $return = ['sale_order_item_id' => $item->id, 'quantity' => 1, 'reason' => 'Wrong color'];
        $this->postJson($customerPath.'/returns', $return)->assertUnprocessable();

        Sanctum::actingAs($cashier);
        $this->patchJson("/api/payments/{$payment->id}/confirm", ['amount' => '110.00', 'currency_code' => 'USD'])->assertOk();
        Sanctum::actingAs($buyer);
        $this->getJson($customerPath)->assertOk()->assertJsonPath('shipment_status', 'delivered')->assertJsonPath('status', 'paid');
        $this->postJson($customerPath.'/returns', $return)->assertCreated();
        $this->getJson('/api/notifications')->assertOk()->assertJsonPath('unread_count', 6)
            ->assertJsonPath('data.0.type', 'return_requested')->assertJsonPath('data.1.type', 'payment_confirmed')
            ->assertJsonPath('data.2.type', 'shipment_delivered');
    }

    public function test_returns_limit_quantity_and_restock_and_refund_once(): void
    {
        ['manager' => $manager, 'buyer' => $buyer, 'order' => $order, 'item' => $item, 'stock' => $stock, 'cashier' => $cashier] = $this->fixture(paid: true);
        $order->shipment()->make()->forceFill(['status' => 'delivered', 'delivered_at' => now()])->save();
        $originalInvoice = $order->invoice()->firstOrFail();
        $customerPath = "/api/my-orders/{$order->id}/returns";
        $data = ['sale_order_item_id' => $item->id, 'quantity' => 1, 'reason' => 'Wrong color'];
        Sanctum::actingAs(User::factory()->create()->assignRole('user'));
        $this->postJson($customerPath, $data)->assertNotFound();
        Sanctum::actingAs($buyer);
        $first = $this->postJson($customerPath, $data)->assertCreated()->assertJsonPath('status', 'requested')->json('id');
        $this->postJson($customerPath, array_replace($data, ['quantity' => 2]))
            ->assertUnprocessable()->assertJsonValidationErrors('quantity');

        $review = "/api/saleOrder/{$order->id}/returns/{$first}";
        Sanctum::actingAs($cashier);
        $this->patchJson($review, ['status' => 'approved'])->assertForbidden();
        Sanctum::actingAs($manager);
        $this->patchJson($review, ['status' => 'received', 'restock' => true])->assertUnprocessable();
        $this->patchJson($review, ['status' => 'approved'])->assertOk();
        $this->assertEquals(8, $stock->fresh()->quantity);
        $this->patchJson($review, ['status' => 'received', 'restock' => true])
            ->assertOk()->assertJsonPath('refund_amount', '50.0000')->assertJsonPath('restocked', true);
        $this->patchJson($review, ['status' => 'received', 'restock' => true])->assertOk();
        $this->assertEquals(9, $stock->fresh()->quantity);

        $refund = ['status' => 'refunded', 'amount' => '50.00', 'currency_code' => 'USD', 'refund_reference' => 'CASH-REF-1'];
        $this->patchJson($review, array_replace($refund, ['amount' => '49.00']))
            ->assertUnprocessable()->assertJsonValidationErrors('amount');
        $this->patchJson($review, $refund)->assertOk()->assertJsonPath('status', 'refunded');
        $this->patchJson($review, $refund)->assertOk()->assertJsonPath('refund_reference', 'CASH-REF-1');
        $this->patchJson($review, array_replace($refund, ['refund_reference' => 'CASH-REF-2']))->assertUnprocessable();

        Sanctum::actingAs($buyer);
        $second = $this->postJson($customerPath, $data)->assertCreated()->json('id');
        Sanctum::actingAs($manager);
        $nextReview = "/api/saleOrder/{$order->id}/returns/{$second}";
        $this->patchJson($nextReview, ['status' => 'approved'])->assertOk();
        $this->patchJson($nextReview, ['status' => 'received', 'restock' => false])->assertOk();
        $this->patchJson($nextReview, $refund)->assertUnprocessable()->assertJsonValidationErrors('refund_reference');
        $this->patchJson($nextReview, array_replace($refund, ['refund_reference' => 'CASH-REF-2']))->assertOk();
        $this->assertEquals(9, $stock->fresh()->quantity);

        Sanctum::actingAs($buyer);
        $this->getJson("/api/my-orders/{$order->id}")->assertOk()
            ->assertJsonPath('invoice.id', $originalInvoice->id)->assertJsonCount(2, 'returns');
        $this->getJson('/api/notifications')->assertOk()->assertJsonPath('unread_count', 8)
            ->assertJsonPath('data.0.type', 'return_refunded')->assertJsonPath('data.1.type', 'return_received');
        $this->assertDatabaseCount('invoices', 1);
    }

    public function test_pending_transfer_cannot_ship_and_customer_can_cancel_before_submitting_it(): void
    {
        ['manager' => $manager, 'buyer' => $buyer, 'order' => $order, 'stock' => $stock, 'payment' => $payment] = $this->fixture(cash: false);
        Sanctum::actingAs($manager);
        $this->patchJson("/api/saleOrder/{$order->id}/shipment", ['status' => 'ready'])->assertUnprocessable();
        Sanctum::actingAs(User::factory()->create()->assignRole('user'));
        $this->patchJson("/api/my-orders/{$order->id}/cancel")->assertNotFound();
        Sanctum::actingAs($buyer);
        $this->patchJson("/api/my-orders/{$order->id}/cancel")->assertOk()->assertJsonPath('status', 'cancelled');
        $this->patchJson("/api/my-orders/{$order->id}/cancel")->assertUnprocessable();
        $this->assertEquals(10, $stock->fresh()->quantity);
        Sanctum::actingAs($manager);
        $this->patchJson("/api/payments/{$payment->id}/confirm")->assertUnprocessable();
        $this->assertSame('pending', $payment->fresh()->status);
    }

    public function test_partial_returns_allocate_rounding_across_units_instead_of_refunding_more_than_the_order(): void
    {
        ['manager' => $manager, 'buyer' => $buyer, 'order' => $order, 'item' => $item] = $this->fixture(
            paid: true, quantity: 3, price: '3.33', total: '10.00', shippingCost: '0.00',
        );
        $order->shipment()->make()->forceFill(['status' => 'delivered'])->save();
        foreach (['3.3300', '3.3400', '3.3300'] as $amount) {
            Sanctum::actingAs($buyer);
            $id = $this->postJson("/api/my-orders/{$order->id}/returns", [
                'sale_order_item_id' => $item->id, 'quantity' => 1, 'reason' => 'Partial return',
            ])->assertCreated()->json('id');
            Sanctum::actingAs($manager);
            $review = "/api/saleOrder/{$order->id}/returns/{$id}";
            $this->patchJson($review, ['status' => 'approved'])->assertOk();
            $this->patchJson($review, ['status' => 'received', 'restock' => false])
                ->assertOk()->assertJsonPath('refund_amount', $amount);
        }
    }
}
