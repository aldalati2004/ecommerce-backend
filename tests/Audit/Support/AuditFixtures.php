<?php

namespace Tests\Audit\Support;

use App\Models\Address;
use App\Models\Brand;
use App\Models\Cart;
use App\Models\CartItems;
use App\Models\Category;
use App\Models\inventory;
use App\Models\Invoices;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\productVariant;
use App\Models\SaleOrderItem;
use App\Models\SaleOrders;
use App\Models\ShippingMethods;
use App\Models\User;
use Database\Seeders\CurrencySeeder;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

trait AuditFixtures
{
    protected function auditUser(array $overrides = []): User
    {
        return User::create(array_merge([
            'f_name' => 'Audit',
            'l_name' => 'User',
            'email' => 'audit'.uniqid().'@example.com',
            'password' => 'password123',
        ], $overrides));
    }

    protected function auditAdmin(array $permissions = []): User
    {
        $admin = $this->auditUser(['email' => 'admin'.uniqid().'@example.com']);
        foreach ($permissions as $p) {
            Permission::findOrCreate($p, 'web');
            $admin->givePermissionTo($p);
        }

        return $admin;
    }

    protected function auditVariant(int $stock = 10, float $price = 50, bool $active = true): array
    {
        $category = Category::create(['name' => 'Cat'.uniqid(), 'description' => null]);
        $brand = Brand::create(['name' => 'Brand'.uniqid(), 'description' => 'desc']);
        $product = Product::create([
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'name' => 'Audit Product '.uniqid(),
            'is_active' => $active,
        ]);
        $variant = productVariant::create([
            'product_id' => $product->id,
            'sku' => 'SKU-'.uniqid(),
            'price' => $price,
        ]);
        $inv = inventory::create(['product_variant_id' => $variant->id, 'quantity' => $stock]);

        return [$variant->fresh('product'), $inv, $product];
    }

    protected function auditAddress(User $user): Address
    {
        return Address::create([
            'user_id' => $user->id,
            'address_line' => 'line 1',
            'city' => 'city',
            'country' => 'country',
            'postal_code' => '0000',
        ]);
    }

    protected function auditShipping(float $cost = 10): ShippingMethods
    {
        return ShippingMethods::firstOrCreate(
            ['name' => 'Standard'],
            ['cost' => $cost, 'estimated_days' => 3]
        );
    }

    protected function auditCart(User $user, productVariant $variant, int $quantity): Cart
    {
        $cart = Cart::firstOrCreate(['user_id' => $user->id]);
        CartItems::create([
            'cart_id' => $cart->id,
            'product_variant_id' => $variant->id,
            'quantity' => $quantity,
        ]);

        return $cart;
    }

    /** Creates an order + item + invoice + payment for $user directly in DB. */
    protected function auditOrder(User $user, array $opts = []): SaleOrders
    {
        [$variant] = $this->auditVariant($opts['stock'] ?? 10, $opts['price'] ?? 50);
        $status = $opts['status'] ?? 'pending';
        $order = SaleOrders::create([
            'user_id' => $user->id,
            'shipping_method_id' => $this->auditShipping()->id,
            'address_id' => ($opts['address'] ?? $this->auditAddress($user))->id,
            'status' => $status,
            'shipping_cost' => 10,
            'total' => 110,
            'currency_code' => 'USD',
            'exchange_rate' => 1,
            'total_usd' => 110,
            'total_local' => 110,
            'shipping_cost_local' => 10,
        ]);
        SaleOrderItem::create([
            'sale_order_id' => $order->id,
            'product_variant_id' => $variant->id,
            'product_name' => 'Audit Product',
            'sku' => $variant->sku,
            'quantity' => $opts['quantity'] ?? 2,
            'unit_price' => 50,
            'currency_code' => 'USD',
            'exchange_rate' => 1,
            'unit_price_local' => 50,
        ]);
        if ($opts['invoice'] ?? true) {
            Invoices::create([
                'sale_order_id' => $order->id,
                'invoice_number' => 'INV-'.str_pad($order->id, 11, '0', STR_PAD_LEFT),
                'issued_at' => now(),
            ]);
        }
        if ($opts['payment'] ?? true) {
            Payment::create([
                'sale_order_id' => $order->id,
                'payment_method_id' => PaymentMethod::firstOrCreate(
                    ['name' => 'cash'], ['is_active' => true]
                )->id,
                'amount' => 110,
                'status' => $opts['payment_status'] ?? 'pending',
                'currency_code' => 'USD',
                'exchange_rate' => 1,
                'amount_usd' => 110,
            ]);
        }

        return $order->fresh();
    }

    protected function auditShamCashOrder(User $buyer, ?string $reference = null): SaleOrders
    {
        $order = $this->auditOrder($buyer, ['invoice' => false]);
        $method = PaymentMethod::withTrashed()->where('code', PaymentMethod::SHAM_CASH)->sole();
        $order->payment->forceFill([
            'payment_method_id' => $method->id, 'payment_method_name' => $method->name,
            'payment_method_code' => PaymentMethod::SHAM_CASH, 'merchant_reference' => (string) Str::uuid(),
            'transfer_reference' => $reference,
        ])->save();

        return $order;
    }

    protected function auditSeedCurrency(): void
    {
        $this->seed(CurrencySeeder::class);
        PaymentMethod::firstOrCreate(['name' => 'cash'], ['is_active' => true]);
    }

    protected function asUser(User $user): static
    {
        Sanctum::actingAs($user);

        return $this;
    }
}
