<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Brand;
use App\Models\Cart;
use App\Models\CartItems;
use App\Models\Category;
use App\Models\Currency;
use App\Models\inventory;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\productVariant;
use App\Models\SaleOrders;
use App\Models\ShippingMethods;
use App\Models\Store;
use App\Models\User;
use Brick\Math\BigDecimal;
use Database\Seeders\CurrencySeeder;
use Database\Seeders\PaymentMethodSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class PaymentsTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_sees_only_available_payment_methods_for_the_selected_store(): void
    {
        $store = Store::create(['name' => 'Second store', 'slug' => 'second-store']);
        $store->branches()->create(['name' => 'Main', 'slug' => 'main']);
        $shamCash = PaymentMethod::where('code', PaymentMethod::SHAM_CASH)->firstOrFail();
        $this->getJson('/api/storefront/payment-methods')->assertOk()->assertExactJson([]);

        $shamCash->forceFill(['is_active' => true, 'qr_path' => 'payment/receiving.png'])->save();
        $this->getJson('/api/storefront/payment-methods')->assertOk()->assertExactJson([[
            'id' => $shamCash->id,
            'name' => $shamCash->name,
            'code' => PaymentMethod::SHAM_CASH,
            'supported_currencies' => ['USD', 'SYP'],
        ]]);
        $this->getJson('/api/storefront/payment-methods', ['X-Store' => $store->slug])
            ->assertOk()->assertExactJson([]);
        $this->getJson('/api/paymeth')->assertUnauthorized();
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

    private function makeOrder(User $user, array $overrides = []): SaleOrders
    {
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

        return SaleOrders::create(array_merge([
            'user_id' => $user->id,
            'address_id' => $address->id,
            'shipping_method_id' => $shipping->id,
            'status' => 'pending',
            'shipping_cost' => 10,
            'total' => 100,
            'total_usd' => 100,
            'total_local' => 100,
            'currency_code' => 'USD',
            'exchange_rate' => 1,
        ], $overrides));
    }

    private function makePaymentMethod(bool $active = true): PaymentMethod
    {
        return PaymentMethod::create([
            'name' => 'method-'.uniqid(),
            'description' => 'desc',
            'is_active' => $active,
        ]);
    }

    private function makeCheckoutFixtures(User $user): array
    {
        $this->seed(CurrencySeeder::class);

        $address = Address::create([
            'user_id' => $user->id,
            'address_line' => 'line',
            'city' => 'city',
            'country' => 'country',
            'postal_code' => '0000',
        ]);
        $shipping = ShippingMethods::firstOrCreate(
            ['name' => 'Standard'],
            ['cost' => 10, 'estimated_days' => 3]
        );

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
            'price' => 50,
        ]);
        inventory::create(['product_variant_id' => $variant->id, 'quantity' => 50]);

        $cart = Cart::create(['user_id' => $user->id]);
        CartItems::create([
            'cart_id' => $cart->id,
            'product_variant_id' => $variant->id,
            'quantity' => 1,
        ]);

        return [$address, $shipping];
    }

    private function asPaymentAdmin(): User
    {
        $admin = $this->makeUser();
        foreach (['update paymentMethods', 'view payment', 'confirm payment', 'update saleOrder', 'view currencies', 'manage currencies'] as $name) {
            $permission = Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
            $admin->givePermissionTo($permission);
        }

        Sanctum::actingAs($admin);

        return $admin;
    }

    public function test_sham_cash_starts_hidden_and_checkout_returns_the_assigned_qr_amount_and_currency(): void
    {
        Storage::fake('local');
        $method = PaymentMethod::where('code', PaymentMethod::SHAM_CASH)->firstOrFail();
        $user = $this->makeUser();
        [$address, $shipping] = $this->makeCheckoutFixtures($user);
        $checkout = [
            'address_id' => $address->id,
            'shipping_method_id' => $shipping->id,
            'payment_method_id' => $method->id,
        ];
        $upload = '/api/admin/payment-methods/sham-cash/qr';
        Sanctum::actingAs($user);
        $this->getJson('/api/paymeth')->assertExactJson([]);
        $this->postJson('/api/saleOrder', $checkout)->assertUnprocessable();
        $this->post($upload, ['qr_image' => UploadedFile::fake()->image('qr.png')])->assertForbidden();

        $admin = $this->asPaymentAdmin();
        $this->postJson($upload, ['qr_image' => 'invalid'])->assertJsonValidationErrors('qr_image');
        $this->post($upload, ['qr_image' => UploadedFile::fake()->image('first.png', 80, 80)])->assertOk();
        $firstPath = $method->refresh()->qr_path;
        Storage::disk('local')->assertExists($firstPath);
        $firstImage = Storage::disk('local')->get($firstPath);

        Sanctum::actingAs($user);
        $this->getJson('/api/paymeth')->assertJsonFragment(['code' => PaymentMethod::SHAM_CASH]);
        $order = $this->postJson('/api/saleOrder', $checkout, ['X-Currency' => 'SYP'])
            ->assertOk()
            ->assertJsonPath('order.status', 'awaiting_payment')
            ->assertJsonPath('sham_cash.verification_status', 'awaiting_payment')
            ->assertJsonPath('sham_cash.currency_code', 'SYP')
            ->assertJsonMissingPath('invoice');
        $this->assertEquals((float) SaleOrders::findOrFail($order->json('order.id'))->total_local, (float) $order->json('sham_cash.amount'));
        $this->assertDatabaseCount('invoices', 0);
        $orderId = $order->json('order.id');
        $url = $order->json('sham_cash.qr_image_url');
        $this->assertStringEndsWith("/api/my-orders/{$orderId}/sham-cash/qr", $url);

        foreach (['jpeg', 'webp'] as $format) {
            Sanctum::actingAs($admin);
            $this->post($upload, ['qr_image' => UploadedFile::fake()->image("replacement.{$format}")])->assertOk();
            $this->assertNotSame($firstPath, $method->refresh()->qr_path);

            Sanctum::actingAs($user);
            $image = $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/png');
            $this->assertSame($firstImage, $image->streamedContent());

            [$newAddress, $newShipping] = $this->makeCheckoutFixtures($otherUser = $this->makeUser());
            Sanctum::actingAs($otherUser);
            $this->get($url)->assertNotFound();
            $nextOrder = $this->postJson('/api/saleOrder', [
                'address_id' => $newAddress->id,
                'shipping_method_id' => $newShipping->id,
                'payment_method_id' => $method->id,
            ])->assertOk();
            $nextImage = $this->get($nextOrder->json('sham_cash.qr_image_url'))->assertOk()
                ->assertHeader('Content-Type', "image/{$format}");
            $this->assertSame(Storage::disk('local')->get($method->qr_path), $nextImage->streamedContent());
        }
    }

    public function test_sham_cash_confirmation_matches_the_transfer_and_issues_one_invoice(): void
    {
        Storage::fake('local');
        $admin = $this->asPaymentAdmin();
        $methodId = $this->post('/api/admin/payment-methods/sham-cash/qr', [
            'qr_image' => UploadedFile::fake()->image('qr.png'),
        ])->assertOk()->json('id');
        $user = $this->makeUser();
        [$address, $shipping] = $this->makeCheckoutFixtures($user);
        Sanctum::actingAs($user);
        $result = $this->postJson('/api/saleOrder', [
            'address_id' => $address->id,
            'shipping_method_id' => $shipping->id,
            'payment_method_id' => $methodId,
        ])->assertOk();
        $order = SaleOrders::findOrFail($result->json('order.id'));
        $statusUrl = "/api/my-orders/{$order->id}/sham-cash";
        $sandboxUrl = "/api/payment-sandbox/sham-cash/{$order->id}/confirm";
        $transfer = [
            'merchant_reference' => $result->json('sham_cash.merchant_reference'),
            'transaction_id' => 'test-transfer-001',
            'amount' => $result->json('sham_cash.amount'),
            'currency_code' => $result->json('sham_cash.currency_code'),
        ];
        $this->getJson($statusUrl)->assertOk()
            ->assertJsonPath('order_status', 'awaiting_payment')
            ->assertJsonPath('invoice', null);
        $this->getJson('/api/invoices')->assertExactJson([]);
        $this->postJson($sandboxUrl, $transfer)->assertNotFound();

        Sanctum::actingAs($admin);
        $this->patchJson('/api/payments/'.$result->json('sham_cash.payment_id').'/confirm')->assertUnprocessable();
        config(['payments.sham_cash_sandbox' => true]);
        Sanctum::actingAs($this->makeUser());
        $this->postJson($sandboxUrl, $transfer)->assertNotFound();
        Sanctum::actingAs($user);
        if (DB::getDriverName() === 'pgsql') {
            $this->postJson($sandboxUrl, $transfer)->assertNotFound();
            $this->assertDatabaseEmpty('invoices');
            $this->assertSame('pending', $order->refresh()->status);

            return;
        }
        foreach ([
            ['merchant_reference' => (string) Str::uuid()],
            ['amount' => '60.0001'],
            ['currency_code' => 'SYP'],
        ] as $mismatch) {
            $this->postJson($sandboxUrl, array_replace($transfer, $mismatch))->assertUnprocessable();
        }
        $this->app->instance('env', 'production');
        $this->postJson($sandboxUrl, $transfer)->assertNotFound();
        $this->app->instance('env', 'testing');
        $this->assertDatabaseCount('invoices', 0);
        $this->assertSame('pending', $order->refresh()->status);

        $result = $this->postJson($sandboxUrl, $transfer)->assertOk()
            ->assertJsonPath('simulation', true)
            ->assertJsonPath('order_status', 'paid');
        $invoice = $result->json('invoice');
        $this->assertNotEmpty($invoice['invoice_number']);
        $this->postJson($sandboxUrl, $transfer)->assertOk()->assertJsonPath('invoice', $invoice);
        $this->postJson($sandboxUrl, array_replace($transfer, ['transaction_id' => 'different']))->assertUnprocessable();
        $this->getJson($statusUrl)->assertOk()->assertJsonPath('order_status', 'paid')->assertJsonPath('invoice', $invoice);
        $this->getJson('/api/invoices')->assertOk()->assertJsonPath('0.id', $invoice['id']);
        $this->assertDatabaseCount('invoices', 1);
        $this->assertSame('paid', $order->refresh()->status);
        $this->assertNotNull($order->payment->paid_at);

        $otherOrder = $this->makeOrder($user, ['total' => 60, 'total_local' => 60]);
        $otherReference = (string) Str::uuid();
        $otherOrder->payment()->create([
            'payment_method_id' => $methodId,
            'amount' => 60,
            'merchant_reference' => $otherReference,
        ]);
        $this->postJson("/api/payment-sandbox/sham-cash/{$otherOrder->id}/confirm", array_replace($transfer, [
            'merchant_reference' => $otherReference,
        ]))->assertUnprocessable()->assertJsonValidationErrors('transaction_id');
        $this->assertSame('pending', $otherOrder->refresh()->status);
        $this->assertDatabaseCount('invoices', 1);

        $previousInvoice = $otherOrder->issueInvoice();
        $this->getJson("/api/invoices/{$previousInvoice->id}")->assertNotFound();
        $this->getJson("/api/my-orders/{$otherOrder->id}")->assertOk()->assertJsonPath('invoice', null);
        $this->postJson("/api/payment-sandbox/sham-cash/{$otherOrder->id}/confirm", array_replace($transfer, [
            'merchant_reference' => $otherReference,
            'transaction_id' => 'test-transfer-002',
        ]))->assertOk()->assertJsonPath('invoice.id', $previousInvoice->id);
        $this->getJson("/api/invoices/{$previousInvoice->id}")->assertOk();
        $this->assertDatabaseCount('invoices', 2);
    }

    public function test_checkout_rejects_unsupported_sham_cash_currencies_without_consuming_the_cart(): void
    {
        Storage::fake('local');
        $this->asPaymentAdmin();
        $methodId = $this->post('/api/admin/payment-methods/sham-cash/qr', [
            'qr_image' => UploadedFile::fake()->image('qr.png'),
        ])->assertOk()->json('id');
        $user = $this->makeUser();
        [$address, $shipping] = $this->makeCheckoutFixtures($user);
        Sanctum::actingAs($user);
        $this->getJson("/api/paymeth/{$methodId}")
            ->assertOk()->assertJsonPath('supported_currencies', ['USD', 'SYP']);
        $checkout = [
            'address_id' => $address->id,
            'shipping_method_id' => $shipping->id,
            'payment_method_id' => $methodId,
        ];

        $this->postJson('/api/saleOrder', $checkout, ['X-Currency' => 'EUR'])
            ->assertUnprocessable()->assertJsonValidationErrors('currency_code');
        $this->postJson('/api/saleOrder?currency=GBP', $checkout)
            ->assertUnprocessable()->assertJsonValidationErrors('currency_code');
        $this->postJson('/api/sham-cash/checkout', [
            'address_id' => $address->id,
            'shipping_method_id' => $shipping->id,
        ], ['X-Currency' => 'EUR'])->assertUnprocessable()->assertJsonValidationErrors('currency_code');
        $this->assertDatabaseCount('sale_orders', 0);
        $this->assertDatabaseCount('payments', 0);
        $this->assertDatabaseCount('invoices', 0);
        $this->assertDatabaseCount('cart_items', 1);
        $this->assertSame(50, (int) inventory::firstOrFail()->quantity);

        $cash = $this->makePaymentMethod();
        $this->postJson('/api/saleOrder', array_replace($checkout, ['payment_method_id' => $cash->id]), ['X-Currency' => 'EUR'])
            ->assertOk()->assertJsonPath('order.currency_code', 'EUR');
    }

    public function test_sham_cash_checkout_offers_only_its_active_currencies(): void
    {
        Storage::fake('local');
        $this->asPaymentAdmin();
        $methodId = $this->post('/api/admin/payment-methods/sham-cash/qr', [
            'qr_image' => UploadedFile::fake()->image('qr.png'),
        ])->assertOk()->json('id');
        $cash = $this->makePaymentMethod();
        config(['payments.default_method_id' => $cash->id]);

        foreach (['USD', 'SYP'] as $currency) {
            $user = $this->makeUser();
            [$address, $shipping] = $this->makeCheckoutFixtures($user);
            Sanctum::actingAs($user);
            $payload = ['address_id' => $address->id, 'shipping_method_id' => $shipping->id];

            $this->postJson('/api/sham-cash/checkout', $payload + ['payment_method_id' => $cash->id], ['X-Currency' => $currency])
                ->assertUnprocessable()->assertJsonValidationErrors('payment_method_id');
            $checkout = $this->postJson('/api/sham-cash/checkout', $payload, ['X-Currency' => $currency])
                ->assertOk()->assertJsonPath('sham_cash.currency_code', $currency);
            $this->assertDatabaseHas('payments', [
                'id' => $checkout->json('sham_cash.payment_id'),
                'payment_method_id' => $methodId,
            ]);
        }

        $currencies = $this->getJson('/api/sham-cash/currencies')->assertOk();
        $this->assertSame(['USD', 'SYP'], array_column($currencies->json('data'), 'code'));
        $this->getJson('/api/currencies')->assertOk()->assertJsonFragment(['code' => 'EUR']);

        Currency::where('code', 'SYP')->firstOrFail()->update(['is_active' => false]);
        $currencies = $this->getJson('/api/sham-cash/currencies')->assertOk();
        $this->assertSame(['USD'], array_column($currencies->json('data'), 'code'));
    }

    public function test_admin_syp_rate_changes_apply_to_new_sham_cash_orders(): void
    {
        Storage::fake('local');
        $admin = $this->asPaymentAdmin();
        $this->post('/api/admin/payment-methods/sham-cash/qr', [
            'qr_image' => UploadedFile::fake()->image('qr.png'),
        ])->assertOk();
        $customer = $this->makeUser();
        [$address, $shipping] = $this->makeCheckoutFixtures($customer);
        $syp = Currency::where('code', 'SYP')->firstOrFail();
        $rateUrl = "/api/Admincurrencies/{$syp->id}";

        Sanctum::actingAs($customer);
        $this->putJson($rateUrl, ['rate' => 10000])->assertForbidden();
        Sanctum::actingAs($admin);
        $this->putJson($rateUrl, ['rate' => 10000])->assertOk();
        Sanctum::actingAs($customer);
        $first = $this->postJson('/api/sham-cash/checkout', [
            'address_id' => $address->id,
            'shipping_method_id' => $shipping->id,
        ], ['X-Currency' => 'SYP'])->assertOk()->assertJsonPath('sham_cash.amount', '600000');

        Sanctum::actingAs($admin);
        $this->putJson($rateUrl, ['rate' => 12000])->assertOk();
        $this->assertDatabaseHas('exchange_rate_histories', [
            'currency_id' => $syp->id,
            'old_rate' => 10000,
            'new_rate' => 12000,
            'changed_by' => $admin->id,
        ]);

        $secondCustomer = $this->makeUser();
        [$secondAddress] = $this->makeCheckoutFixtures($secondCustomer);
        Sanctum::actingAs($secondCustomer);
        $this->postJson('/api/sham-cash/checkout', [
            'address_id' => $secondAddress->id,
            'shipping_method_id' => $shipping->id,
        ], ['X-Currency' => 'SYP'])->assertOk()->assertJsonPath('sham_cash.amount', '720000');

        Sanctum::actingAs($customer);
        $this->getJson('/api/my-orders/'.$first->json('order.id').'/sham-cash')
            ->assertOk()->assertJsonPath('amount', $this->storedMoney('600000'));
    }

    public function test_legacy_unpaid_euro_order_cannot_accept_a_sham_cash_transfer(): void
    {
        Storage::fake('local');
        $admin = $this->asPaymentAdmin();
        $methodId = $this->post('/api/admin/payment-methods/sham-cash/qr', [
            'qr_image' => UploadedFile::fake()->image('qr.png'),
        ])->assertOk()->json('id');
        $user = $this->makeUser();
        $order = $this->makeOrder($user, ['currency_code' => 'EUR']);
        $reference = (string) Str::uuid();
        $payment = $order->payment()->create([
            'payment_method_id' => $methodId,
            'amount' => 100,
            'currency_code' => 'EUR',
            'merchant_reference' => $reference,
        ]);

        Sanctum::actingAs($user);
        $detailsUrl = "/api/my-orders/{$order->id}/sham-cash";
        $this->getJson($detailsUrl)->assertOk()->assertJsonPath('qr_image_url', null);
        $this->getJson("$detailsUrl/qr")->assertUnprocessable();
        $this->postJson("$detailsUrl/reference", ['transfer_reference' => 'LEGACY-EUR'])
            ->assertUnprocessable()->assertJsonValidationErrors('currency_code');

        Sanctum::actingAs($admin);
        $this->patchJson("/api/payments/{$payment->id}/confirm", [
            'transfer_reference' => 'LEGACY-EUR',
            'amount' => '100',
            'currency_code' => 'EUR',
        ])->assertUnprocessable()->assertJsonValidationErrors('currency_code');
        $this->assertSame('pending', $order->refresh()->status);
        $this->assertDatabaseCount('invoices', 0);
    }

    public function test_staff_can_confirm_a_submitted_sham_cash_transfer_once_after_matching_the_details(): void
    {
        Storage::fake('local');
        $admin = $this->asPaymentAdmin();
        $methodId = $this->post('/api/admin/payment-methods/sham-cash/qr', [
            'qr_image' => UploadedFile::fake()->image('qr.png'),
        ])->assertOk()->json('id');
        $user = $this->makeUser();
        [$address, $shipping] = $this->makeCheckoutFixtures($user);
        Sanctum::actingAs($user);
        $checkout = $this->postJson('/api/saleOrder', [
            'address_id' => $address->id,
            'shipping_method_id' => $shipping->id,
            'payment_method_id' => $methodId,
        ])->assertOk()->assertJsonPath('order.status', 'awaiting_payment');

        $orderId = $checkout->json('order.id');
        $statusUrl = "/api/my-orders/{$orderId}/sham-cash";
        $confirmUrl = '/api/payments/'.$checkout->json('sham_cash.payment_id').'/confirm';
        $details = [
            'transfer_reference' => 'DEMO-301',
            'amount' => $checkout->json('sham_cash.amount'),
            'currency_code' => $checkout->json('sham_cash.currency_code'),
        ];

        Sanctum::actingAs($admin);
        $this->patchJson($confirmUrl, $details)->assertUnprocessable();
        Sanctum::actingAs($this->makeUser());
        $this->postJson("$statusUrl/reference", ['transfer_reference' => 'DEMO-301'])->assertNotFound();
        Sanctum::actingAs($user);
        $this->postJson("$statusUrl/reference", ['transfer_reference' => 'demo-301'])
            ->assertOk()->assertJsonPath('verification_status', 'awaiting_verification');
        $this->patchJson($confirmUrl, $details)->assertForbidden();
        $this->getJson($statusUrl)->assertOk()
            ->assertJsonPath('order_status', 'awaiting_verification')
            ->assertJsonPath('invoice', null);

        $otherOrder = $this->makeOrder($user);
        $otherOrder->payment()->create([
            'payment_method_id' => $methodId,
            'amount' => 100,
            'merchant_reference' => (string) Str::uuid(),
        ]);
        $this->postJson("/api/my-orders/{$otherOrder->id}/sham-cash/reference", ['transfer_reference' => 'DEMO-301'])
            ->assertUnprocessable()->assertJsonValidationErrors('transfer_reference');

        Sanctum::actingAs($admin);
        $queue = '/api/payments?'.http_build_query(['filter' => ['verification_status' => 'awaiting_verification']]);
        $this->getJson($queue)->assertOk()->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.verification_status', 'awaiting_verification');
        foreach ([
            ['amount' => '60.0001'],
            ['currency_code' => 'SYP'],
            ['transfer_reference' => 'DEMO-302'],
        ] as $mismatch) {
            $this->patchJson($confirmUrl, array_replace($details, $mismatch))->assertUnprocessable();
        }
        $this->assertDatabaseCount('invoices', 0);
        $invoice = $this->patchJson($confirmUrl, $details)->assertOk()
            ->assertJsonPath('data.sale_order.status', 'paid')->json('invoice');
        $this->assertNotEmpty($invoice['invoice_number']);
        $this->patchJson($confirmUrl, $details)->assertOk()->assertJsonPath('invoice', $invoice);
        $this->getJson($queue)->assertOk()->assertJsonPath('meta.total', 0);

        Sanctum::actingAs($user);
        $this->getJson($statusUrl)->assertOk()->assertJsonPath('order_status', 'paid')->assertJsonPath('invoice', $invoice);
        $this->postJson("/api/my-orders/{$otherOrder->id}/sham-cash/reference", ['transfer_reference' => 'demo-301'])
            ->assertUnprocessable()->assertJsonValidationErrors('transfer_reference');

        config(['payments.sham_cash_sandbox' => true]);
        $sandbox = $this->postJson("/api/payment-sandbox/sham-cash/{$orderId}/confirm", [
            'merchant_reference' => $checkout->json('sham_cash.merchant_reference'),
            'transaction_id' => 'DEMO-301',
            'amount' => $details['amount'],
            'currency_code' => $details['currency_code'],
        ]);
        if (DB::getDriverName() === 'sqlite') {
            $sandbox->assertOk()->assertJsonPath('invoice', $invoice);
        } else {
            $sandbox->assertNotFound();
        }

        $previousPayment = Payment::findOrFail($checkout->json('sham_cash.payment_id'));
        $previousPayment->forceFill(['provider_transaction_id' => 'demo-301', 'transfer_reference' => null])->save();
        $this->postJson("/api/my-orders/{$otherOrder->id}/sham-cash/reference", ['transfer_reference' => 'DEMO-301'])
            ->assertUnprocessable()->assertJsonValidationErrors('transfer_reference');
        $this->assertDatabaseCount('invoices', 1);
    }

    public function test_visa_simulation_is_admin_only_without_real_orders_or_payments(): void
    {
        $visa = PaymentMethod::where('code', PaymentMethod::VISA_TEST)->firstOrFail();
        $user = $this->makeUser();
        [$address, $shipping] = $this->makeCheckoutFixtures($user);
        $url = '/api/admin/payment-sandbox/visa';
        Sanctum::actingAs($user);
        $this->postJson($url, ['scenario' => 'success'])->assertForbidden();
        $this->getJson("/api/paymeth/{$visa->id}")->assertNotFound();
        $this->postJson('/api/saleOrder', [
            'address_id' => $address->id,
            'shipping_method_id' => $shipping->id,
            'payment_method_id' => $visa->id,
        ])->assertUnprocessable();

        $this->asPaymentAdmin();
        $this->putJson("/api/paymentmethod/{$visa->id}", ['is_active' => true])->assertUnprocessable();
        foreach (['success' => 'paid', 'failure' => 'failed'] as $scenario => $status) {
            $this->postJson($url, ['scenario' => $scenario])->assertOk()
                ->assertJsonPath('simulation', true)
                ->assertJsonPath('status', $status);
        }
        $this->postJson($url, ['scenario' => 'invalid'])->assertUnprocessable();
        $this->postJson($url, ['scenario' => 'success', 'extra' => 'unexpected'])->assertUnprocessable();
        $this->app->instance('env', 'production');
        $this->postJson($url, ['scenario' => 'success'])->assertNotFound();
        $this->assertDatabaseCount('sale_orders', 0);
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_sham_cash_underpayment_stays_unpaid_and_customer_sees_the_requested_amount(): void
    {
        Storage::fake('local');
        $admin = $this->asPaymentAdmin();
        $this->post('/api/admin/payment-methods/sham-cash/qr', [
            'qr_image' => UploadedFile::fake()->image('qr.png'),
        ])->assertOk();
        $customer = $this->makeUser();
        [$address, $shipping] = $this->makeCheckoutFixtures($customer);
        Sanctum::actingAs($customer);
        $checkout = $this->postJson('/api/sham-cash/checkout', [
            'address_id' => $address->id,
            'shipping_method_id' => $shipping->id,
        ], ['X-Currency' => 'USD'])->assertOk();
        $orderId = $checkout->json('order.id');
        $paymentId = $checkout->json('sham_cash.payment_id');
        $statusUrl = "/api/my-orders/{$orderId}/sham-cash";
        $reference = ['transfer_reference' => 'SHORT-ORDER'];
        $this->postJson("$statusUrl/reference", $reference)->assertOk();

        Sanctum::actingAs($admin);
        $approval = $reference + ['amount' => '50.25', 'currency_code' => 'USD'];
        $approvalUrl = "/api/payments/{$paymentId}/confirm";
        $this->patchJson($approvalUrl, array_replace($approval, ['transfer_reference' => 'WRONG']))
            ->assertUnprocessable()->assertJsonValidationErrors('transfer_reference');
        $this->assertDatabaseCount('sham_cash_reviews', 0);
        $this->patchJson($approvalUrl, $approval)
            ->assertUnprocessable()->assertJsonValidationErrors('amount');
        $this->patchJson($approvalUrl, $approval)
            ->assertUnprocessable()->assertJsonValidationErrors('amount');
        $adminRecord = $this->getJson("/api/payments/{$paymentId}")->assertOk();
        $this->assertEquals(9.75, $adminRecord->json('underpayment.shortfall'));
        $this->assertDatabaseHas('payments', ['id' => $paymentId, 'status' => 'pending', 'paid_at' => null]);
        $this->assertDatabaseHas('sale_orders', ['id' => $orderId, 'status' => 'pending']);
        $this->assertDatabaseCount('invoices', 0);

        Sanctum::actingAs($customer);
        $this->getJson($statusUrl, ['X-Locale' => 'ar'])->assertOk()
            ->assertJsonPath('order_status', 'underpaid')
            ->assertJsonPath('invoice', null)
            ->assertJsonPath('qr_image_url', null)
            ->assertJsonPath('underpayment.required_amount', $this->storedMoney('60'))
            ->assertJsonPath('underpayment.received_amount', $this->storedMoney('50.25'))
            ->assertJsonPath('underpayment.shortfall', $this->storedMoney('9.75'))
            ->assertJsonPath('underpayment.message', fn ($message) => str_contains($message, 'المبلغ المطلوب'));
        $this->getJson("$statusUrl/qr")->assertUnprocessable();
        $this->postJson("$statusUrl/reference", $reference)->assertOk()->assertJsonPath('order_status', 'underpaid');
        $this->postJson("$statusUrl/reference", ['transfer_reference' => 'ANOTHER-TRANSFER'])
            ->assertUnprocessable()->assertJsonValidationErrors('transfer_reference');

        Sanctum::actingAs($admin);
        $this->patchJson($approvalUrl, array_replace($approval, ['amount' => '60.00']))
            ->assertOk()->assertJsonPath('data.sale_order.status', 'paid');
        Sanctum::actingAs($customer);
        $this->getJson($statusUrl)->assertOk()
            ->assertJsonPath('underpayment', null)
            ->assertJsonPath('order_status', 'paid');
        $this->assertDatabaseCount('invoices', 1);
    }

    public static function shamCashTransferOutcomes(): array
    {
        return [
            'short transfer' => ['140000', 'SYP', 'underpaid', 'underpaid'],
            'full amount on first review' => ['150000', 'SYP', 'matched', 'paid'],
            'excess transfer' => ['160000', 'SYP', 'overpaid', 'awaiting_review'],
            'wrong currency' => ['150000', 'USD', 'currency_mismatch', 'awaiting_review'],
        ];
    }

    #[DataProvider('shamCashTransferOutcomes')]
    public function test_sham_cash_compares_actual_transfer_to_the_saved_150000_order(
        string $received,
        string $receivedCurrency,
        string $reason,
        string $status,
    ): void {
        Storage::fake('local');
        $admin = $this->asPaymentAdmin();
        $this->post('/api/admin/payment-methods/sham-cash/qr', [
            'qr_image' => UploadedFile::fake()->image('qr.png'),
        ])->assertOk();
        $customer = $this->makeUser();
        [$address, $shipping] = $this->makeCheckoutFixtures($customer);
        $shipping->update(['cost' => '9.98']);
        $cartItem = $customer->cart->cartitems()->firstOrFail();
        $cartItem->productVariants->update(['price' => '10.01']);
        $cartItem->update(['quantity' => 2]);
        Currency::where('code', 'SYP')->firstOrFail()->update(['rate' => '5000']);

        Sanctum::actingAs($customer);
        $checkout = $this->postJson('/api/sham-cash/checkout', [
            'address_id' => $address->id,
            'shipping_method_id' => $shipping->id,
        ], ['X-Currency' => 'SYP'])->assertOk()
            ->assertJsonPath('order.total', '150000')
            ->assertJsonPath('order.currency_code', 'SYP')
            ->assertJsonPath('sham_cash.amount', '150000');
        $order = SaleOrders::findOrFail($checkout->json('order.id'));
        $payment = $order->payment()->firstOrFail();
        $statusUrl = "/api/my-orders/{$order->id}/sham-cash";
        $reference = ['transfer_reference' => 'ORDER-150000'];
        $this->postJson("$statusUrl/reference", $reference)->assertOk()
            ->assertJsonPath('order_status', 'awaiting_verification');
        $this->assertDatabaseCount('invoices', 0);

        $cartItem->productVariants->update(['price' => '75.25']);
        Currency::where('code', 'SYP')->firstOrFail()->update(['rate' => '6000']);
        if ($reason === 'underpaid') {
            $payment->update(['amount' => '140000']);
        }

        Sanctum::actingAs($admin);
        $url = "/api/payments/{$payment->id}/confirm";
        $this->getJson("/api/payments/{$payment->id}")->assertOk()
            ->assertJsonPath('required_amount', $this->storedMoney('150000'))
            ->assertJsonPath('required_currency', 'SYP')
            ->assertJsonPath('transfer_reference', $reference['transfer_reference']);

        $review = $reference + ['amount' => $received, 'currency_code' => $receivedCurrency];
        $response = $this->patchJson($url, $review);
        if ($reason === 'matched') {
            $invoice = $response->assertOk()->json('invoice');
            $this->patchJson($url, $review)->assertOk()->assertJsonPath('invoice', $invoice);
        } else {
            $response->assertUnprocessable();
            $this->assertDatabaseHas('payments', ['id' => $payment->id, 'status' => 'pending', 'paid_at' => null]);
        }
        $this->assertDatabaseCount('invoices', $reason === 'matched' ? 1 : 0);
        $this->assertDatabaseCount('sham_cash_reviews', 1);
        $this->getJson("/api/payments/{$payment->id}")->assertOk()
            ->assertJsonPath('transfer_reviews.0.received_amount', $this->storedMoney($received))
            ->assertJsonPath('transfer_reviews.0.received_currency', $receivedCurrency)
            ->assertJsonPath('transfer_reviews.0.reason', $reason)
            ->assertJsonPath('transfer_reviews.0.reviewed_by', $admin->id);

        Sanctum::actingAs($customer);
        $record = $this->getJson($statusUrl, ['X-Locale' => 'ar'])->assertOk()->assertJsonPath('order_status', $status);
        if ($reason === 'underpaid') {
            $record->assertJsonPath('underpayment.required_amount', $this->storedMoney('150000'))
                ->assertJsonPath('underpayment.received_amount', $this->storedMoney('140000'))
                ->assertJsonPath('underpayment.shortfall', $this->storedMoney('10000'))
                ->assertJsonPath('underpayment.message', fn ($message) => str_contains($message, 'المبلغ المحوّل أقل من المطلوب'));
        }
        if ($reason !== 'matched') {
            $record->assertJsonPath('review.reason', $reason)->assertJsonPath('invoice', null);
        }
    }

    public static function seededPaymentMethods(): array
    {
        return [
            'cash on delivery' => ['cash'],
            'bank transfer' => ['Bank Transfer'],
        ];
    }

    private function storedMoney(string $decimal): string
    {
        return DB::getDriverName() === 'pgsql'
            ? (string) BigDecimal::of($decimal)->toScale(4)
            : $decimal;
    }

    #[DataProvider('seededPaymentMethods')]
    public function test_seeded_payment_method_can_be_selected_and_confirmed(string $name): void
    {
        $this->seed(PaymentMethodSeeder::class);
        $method = PaymentMethod::where('name', $name)->firstOrFail();
        $user = $this->makeUser();
        [$address, $shipping] = $this->makeCheckoutFixtures($user);
        Sanctum::actingAs($user);

        $this->getJson('/api/paymeth')
            ->assertOk()
            ->assertJsonFragment(['id' => $method->id, 'name' => $name]);
        $this->getJson("/api/paymeth/{$method->id}")
            ->assertOk()
            ->assertJsonPath('name', $name);

        $response = $this->postJson('/api/saleOrder', [
            'address_id' => $address->id,
            'shipping_method_id' => $shipping->id,
            'payment_method_id' => $method->id,
        ])->assertOk()->assertJsonPath('order.status', 'pending');

        $order = SaleOrders::findOrFail($response->json('order.id'));
        $payment = $order->payment()->firstOrFail();
        $this->assertEquals($method->id, $payment->payment_method_id);
        $this->assertSame('pending', $payment->status);
        $this->assertNull($payment->paid_at);
        $this->assertDatabaseMissing('invoices', ['sale_order_id' => $order->id]);

        Permission::firstOrCreate(['name' => 'confirm payment', 'guard_name' => 'web']);
        $admin = $this->makeUser();
        $admin->givePermissionTo('confirm payment');
        Sanctum::actingAs($admin);
        $confirmation = ['amount' => $order->payableAmount(), 'currency_code' => $order->currency_code];
        $this->patchJson("/api/payments/{$payment->id}/confirm", $confirmation)->assertOk()
            ->assertJsonPath('invoice.sale_order_id', $order->id);

        $this->assertSame('paid', $payment->refresh()->status);
        $this->assertNotNull($payment->paid_at);
        $this->assertSame('paid', $order->refresh()->status);
    }

    public function test_reseeding_preserves_existing_payment_method_settings(): void
    {
        $cash = PaymentMethod::create([
            'name' => 'cash',
            'description' => 'Custom description',
            'is_active' => false,
        ]);
        $removed = PaymentMethod::where('code', PaymentMethod::VISA_TEST)->firstOrFail();
        $removed->delete();

        $this->seed(PaymentMethodSeeder::class);
        $this->seed(PaymentMethodSeeder::class);

        $this->assertSame(4, PaymentMethod::withTrashed()->count());
        $this->assertDatabaseHas('payment_methods', [
            'id' => $cash->id,
            'description' => 'Custom description',
            'is_active' => false,
        ]);
        $this->assertSoftDeleted($removed);
    }

    public function test_admin_can_enable_and_disable_payment_methods_for_checkout(): void
    {
        foreach (['add paymentMethods', 'update paymentMethods'] as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }
        $admin = $this->makeUser();
        $admin->givePermissionTo('add paymentMethods', 'update paymentMethods');
        Sanctum::actingAs($admin);

        $response = $this->postJson('/api/paymentmethod', [
            'name' => 'Merchant transfer',
            'is_active' => false,
        ])->assertCreated();
        $methodId = $response->json('methods.id');
        $this->getJson('/api/paymeth')->assertExactJson([]);
        $this->getJson("/api/paymeth/{$methodId}")->assertNotFound();

        $this->putJson("/api/paymentmethod/{$methodId}", ['is_active' => true])->assertOk();
        $this->getJson("/api/paymeth/{$methodId}")
            ->assertOk()
            ->assertJsonPath('name', 'Merchant transfer');

        $this->putJson("/api/paymentmethod/{$methodId}", ['is_active' => false])->assertOk();
        $this->getJson('/api/paymeth')->assertOk()->assertExactJson([]);
        $this->getJson("/api/paymeth/{$methodId}")->assertNotFound();
    }

    public function test_store_payment_uses_order_total_and_currency_snapshot(): void
    {
        $user = $this->makeUser();
        $method = $this->makePaymentMethod();
        $order = $this->makeOrder($user, [
            'total' => 250,
            'total_local' => 2500,
            'total_usd' => 250,
            'currency_code' => 'SYP',
            'exchange_rate' => 10,
        ]);

        Sanctum::actingAs($user);

        $response = $this->postJson('/api/paymentuser', [
            'sale_order_id' => $order->id,
            'payment_method_id' => $method->id,
            'amount' => 1,
        ]);

        $response->assertCreated();
        $payment = Payment::where('sale_order_id', $order->id)->first();
        $this->assertEquals(2500.0, (float) $payment->amount);
        $this->assertEquals(250.0, (float) $payment->amount_usd);
        $this->assertEquals('SYP', $payment->currency_code);
        $this->assertEquals(10.0, (float) $payment->exchange_rate);
    }

    public function test_store_payment_rejects_invalid_or_inactive_method(): void
    {
        $user = $this->makeUser();
        $order = $this->makeOrder($user);
        $inactive = $this->makePaymentMethod(active: false);

        Sanctum::actingAs($user);

        $this->postJson('/api/paymentuser', [
            'sale_order_id' => $order->id,
            'payment_method_id' => 999999,
            'amount' => 10,
        ])->assertStatus(422);

        $this->postJson('/api/paymentuser', [
            'sale_order_id' => $order->id,
            'payment_method_id' => $inactive->id,
            'amount' => 10,
        ])->assertStatus(422);

        $this->assertDatabaseMissing('payments', ['sale_order_id' => $order->id]);
    }

    public function test_duplicate_payment_for_same_order_is_rejected(): void
    {
        $user = $this->makeUser();
        $method = $this->makePaymentMethod();
        $order = $this->makeOrder($user);
        Payment::create([
            'sale_order_id' => $order->id,
            'payment_method_id' => $method->id,
            'amount' => 100,
            'status' => 'pending',
        ]);

        Sanctum::actingAs($user);

        $this->postJson('/api/paymentuser', [
            'sale_order_id' => $order->id,
            'payment_method_id' => $method->id,
            'amount' => 10,
        ])->assertStatus(422)
            ->assertJsonPath('message', 'A payment already exists for this order');

        $this->assertEquals(1, Payment::where('sale_order_id', $order->id)->count());
    }

    public function test_database_rejects_duplicate_payment_per_order(): void
    {
        $user = $this->makeUser();
        $method = $this->makePaymentMethod();
        $order = $this->makeOrder($user);

        Payment::create([
            'sale_order_id' => $order->id,
            'payment_method_id' => $method->id,
            'amount' => 100,
            'status' => 'pending',
        ]);

        $this->expectException(QueryException::class);
        Payment::create([
            'sale_order_id' => $order->id,
            'payment_method_id' => $method->id,
            'amount' => 100,
            'status' => 'pending',
        ]);
    }

    public function test_admin_payment_resource_shows_user_full_name(): void
    {
        Permission::firstOrCreate(['name' => 'view payment', 'guard_name' => 'web']);
        $admin = $this->makeUser();
        $admin->givePermissionTo('view payment');
        $order = $this->makeOrder($this->makeUser());
        $method = $this->makePaymentMethod();
        Payment::create([
            'sale_order_id' => $order->id,
            'payment_method_id' => $method->id,
            'amount' => 100,
            'status' => 'pending',
        ]);

        Sanctum::actingAs($admin);

        $response = $this->getJson('/api/payments');
        $response->assertOk();
        $this->assertEquals('Test User', $response->json('data.0.sale_order.name user '));
    }

    public function test_admin_payment_records_keep_the_original_method_currency_rate_and_product_prices(): void
    {
        Storage::fake('local');
        $admin = $this->asPaymentAdmin();
        $methodId = $this->post('/api/admin/payment-methods/sham-cash/qr', [
            'qr_image' => UploadedFile::fake()->image('qr.png'),
        ])->assertOk()->json('id');
        $orders = [];

        foreach (['SYP', 'USD'] as $currency) {
            $customer = $this->makeUser();
            [$address, $shipping] = $this->makeCheckoutFixtures($customer);
            Sanctum::actingAs($customer);
            $checkout = $this->postJson('/api/sham-cash/checkout', [
                'address_id' => $address->id,
                'shipping_method_id' => $shipping->id,
            ], ['X-Currency' => $currency])->assertOk();
            $orders[$currency] = $checkout->json();
            $orderId = $checkout->json('order.id');
            $this->postJson("/api/my-orders/{$orderId}/sham-cash/reference", [
                'transfer_reference' => 'RECORD-'.$currency,
            ])->assertOk();
        }

        $sypOrder = SaleOrders::findOrFail($orders['SYP']['order']['id']);
        $item = $sypOrder->sale_order_items()->firstOrFail();
        $sku = $item->sku;
        $variant = $item->productVariant;
        $variant->update(['price' => 85, 'sku' => 'NEW-SKU']);
        $variant->product->update(['name' => 'Renamed product']);
        $syp = Currency::where('code', 'SYP')->firstOrFail();

        Sanctum::actingAs($admin);
        $this->putJson("/api/Admincurrencies/{$syp->id}", ['rate' => 17000])->assertOk();
        $this->putJson("/api/paymentmethod/{$methodId}", ['name' => 'Renamed payment method'])->assertOk();
        foreach ($orders as $currency => $checkout) {
            $payment = $checkout['sham_cash'];
            $this->patchJson('/api/payments/'.$payment['payment_id'].'/confirm', [
                'transfer_reference' => 'RECORD-'.$currency,
                'amount' => $payment['amount'],
                'currency_code' => $currency,
            ])->assertOk();
        }

        $list = $this->getJson('/api/payments?'.http_build_query([
            'filter' => ['status' => 'paid', 'currency_code' => 'SYP', 'payment_method_id' => $methodId],
        ]))->assertOk()->assertJsonCount(1, 'data');
        $record = $list->json('data.0');
        $this->assertSame('paid', $record['status']);
        $this->assertSame('Sham Cash', $record['payment_method']['name']);
        $this->assertSame('sham_cash', $record['payment_method']['code']);
        $this->assertSame('SYP', $record['currency_code']);
        $this->assertNotEmpty($record['paid_at']);
        $this->assertEquals(780000, $record['amount']);
        $this->assertEquals(60, $record['amount_usd']);
        $this->assertEquals(13000, $record['exchange_rate']);
        $list->assertJsonMissingPath('data.0.sale_order.items');

        $detail = $this->getJson('/api/payments/'.$record['id'])
            ->assertOk()
            ->assertJsonPath('transfer_reference', 'RECORD-SYP')
            ->assertJsonPath('sale_order.items.0.product_name', 'Product')
            ->assertJsonPath('sale_order.items.0.sku', $sku)
            ->assertJsonPath('sale_order.items.0.currency_code', 'SYP');
        $this->assertEquals(50, $detail->json('sale_order.items.0.unit_price_usd'));
        $this->assertEquals(650000, $detail->json('sale_order.items.0.unit_price_at_checkout'));

        $usd = $this->getJson('/api/payments/'.$orders['USD']['sham_cash']['payment_id'])
            ->assertOk()->assertJsonPath('currency_code', 'USD');
        $this->assertEquals(60, $usd->json('amount'));
        $this->assertEquals(1, $usd->json('exchange_rate'));

        Sanctum::actingAs($customer);
        $this->getJson('/api/payments')->assertForbidden();
        $this->getJson('/api/payments/'.$record['id'])->assertForbidden();
    }

    public function test_checkout_uses_requested_payment_method(): void
    {
        $user = $this->makeUser();
        [$address, $shipping] = $this->makeCheckoutFixtures($user);
        $method = $this->makePaymentMethod();

        Sanctum::actingAs($user);

        $response = $this->postJson('/api/saleOrder', [
            'address_id' => $address->id,
            'shipping_method_id' => $shipping->id,
            'payment_method_id' => $method->id,
        ]);

        $response->assertOk();
        $order = SaleOrders::latest('id')->first();
        $this->assertEquals($method->id, $order->payment->payment_method_id);
    }

    public function test_checkout_defaults_to_first_active_payment_method(): void
    {
        $user = $this->makeUser();
        [$address, $shipping] = $this->makeCheckoutFixtures($user);
        $this->makePaymentMethod(active: false);
        $active = $this->makePaymentMethod();

        Sanctum::actingAs($user);

        $response = $this->postJson('/api/saleOrder', [
            'address_id' => $address->id,
            'shipping_method_id' => $shipping->id,
        ]);

        $response->assertOk();
        $order = SaleOrders::latest('id')->first();
        $this->assertEquals($active->id, $order->payment->payment_method_id);
    }

    public function test_checkout_rejects_inactive_payment_method(): void
    {
        $user = $this->makeUser();
        [$address, $shipping] = $this->makeCheckoutFixtures($user);
        $inactive = $this->makePaymentMethod(active: false);
        $this->makePaymentMethod();

        Sanctum::actingAs($user);

        $this->postJson('/api/saleOrder', [
            'address_id' => $address->id,
            'shipping_method_id' => $shipping->id,
            'payment_method_id' => $inactive->id,
        ])->assertStatus(422);

        $this->assertEquals(0, SaleOrders::count());
    }
}
