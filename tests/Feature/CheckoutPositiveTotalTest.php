<?php

namespace Tests\Feature;

use App\Domain\Currency\CurrencyRepository;
use App\Domain\Orders\CheckoutTotals;
use App\Models\Cart;
use App\Models\Currency;
use App\Models\inventory;
use App\Models\PaymentMethod;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Audit\Support\AuditFixtures;
use Tests\TestCase;

class CheckoutPositiveTotalTest extends TestCase
{
    use AuditFixtures, RefreshDatabase;

    public static function checkouts(): array
    {
        return [
            'cash' => ['/api/saleOrder', 'cash'],
            'Sham Cash via storefront' => ['/api/saleOrder', PaymentMethod::SHAM_CASH],
            'Sham Cash dedicated' => ['/api/sham-cash/checkout', PaymentMethod::SHAM_CASH],
        ];
    }

    private function prepare(string $path, string $method, string $price, int $shippingCost): array
    {
        $this->auditSeedCurrency();
        $buyer = $this->auditUser();
        [$variant, $stock] = $this->auditVariant();
        $variant->update(['price' => $price]);
        $cart = $this->auditCart($buyer, $variant, 1);
        $shipping = $this->auditShipping($shippingCost);
        $payload = ['address_id' => $this->auditAddress($buyer)->id, 'shipping_method_id' => $shipping->id];
        if ($method === PaymentMethod::SHAM_CASH) {
            $payment = PaymentMethod::where('code', PaymentMethod::SHAM_CASH)->sole();
            $payment->forceFill(['is_active' => true, 'qr_path' => 'checkout-test.png'])->save();
        } else {
            $payment = PaymentMethod::where('name', 'cash')->firstOrFail();
        }
        if ($path === '/api/saleOrder') {
            $payload['payment_method_id'] = $payment->id;
        }
        $this->asUser($buyer)->withHeader('X-Currency', 'USD');

        return [$payload, '/api/checkout/quote?'.http_build_query($payload), $cart, $stock, $shipping];
    }

    private function assertUntouched(Cart $cart, inventory $stock): void
    {
        foreach (['sale_orders', 'sale_order_items', 'payments', 'invoices', 'order_notifications'] as $table) {
            $this->assertDatabaseCount($table, 0);
        }
        $this->assertDatabaseCount('cart_items', 1);
        $this->assertDatabaseHas('cart_items', [
            'cart_id' => $cart->id, 'product_variant_id' => $stock->product_variant_id, 'quantity' => 1,
        ]);
        $this->assertSame(10, (int) $stock->fresh()->quantity);
    }

    #[DataProvider('checkouts')]
    public function test_free_cart_and_free_shipping_are_rejected_even_without_review_tokens(string $path, string $method): void
    {
        [$payload, $url, $cart, $stock] = $this->prepare($path, $method, '0.00', 0);
        $this->postJson($path, $payload, ['X-Locale' => 'en'])->assertUnprocessable()
            ->assertJsonPath('errors.total.0', __('cart.checkout_non_positive_total', [], 'en'));
        $this->getJson($url, ['X-Locale' => 'ar'])->assertUnprocessable()
            ->assertJsonPath('errors.total.0', __('cart.checkout_non_positive_total', [], 'ar'));
        $this->assertUntouched($cart, $stock);
    }

    #[DataProvider('checkouts')]
    public function test_positive_amount_rounding_to_zero_in_the_payment_currency_is_rejected(string $path, string $method): void
    {
        [$payload, $url, $cart, $stock] = $this->prepare($path, $method, '0.01', 0);
        $this->getJson($url)->assertOk()->assertJsonPath('total', '0.01');
        Currency::where('code', 'SYP')->sole()->update(['rate' => '49', 'decimal_places' => 0]);
        app(CurrencyRepository::class)->flush();
        $this->withHeader('X-Currency', 'SYP');
        $this->getJson($url)->assertUnprocessable()->assertJsonValidationErrors('total');
        $this->postJson($path, $payload)->assertUnprocessable()->assertJsonValidationErrors('total');
        $this->assertUntouched($cart, $stock);
        Currency::where('code', 'SYP')->sole()->update(['rate' => '50']);
        app(CurrencyRepository::class)->flush();
        $this->getJson($url)->assertOk()->assertJsonPath('total', '1');
    }

    #[DataProvider('checkouts')]
    public function test_shipping_becoming_free_invalidates_a_previously_positive_review(string $path, string $method): void
    {
        [$payload, $url, $cart, $stock, $shipping] = $this->prepare($path, $method, '0.00', 5);
        $quote = $this->getJson($url)->assertOk()->assertJsonPath('total', '5.00')->json();
        $shipping->update(['cost' => 0]);
        $this->postJson($path, $payload + [
            'expected_total' => $quote['total'], 'expected_currency' => $quote['currency_code'],
            'expected_cart_token' => $quote['cart_token'], 'expected_address_token' => $quote['address_token'],
        ])->assertUnprocessable()->assertJsonValidationErrors('total');
        $this->assertUntouched($cart, $stock);
    }

    public static function positiveOrders(): iterable
    {
        foreach (self::checkouts() as $name => [$path, $method]) {
            yield "$name free shipping" => [$path, $method, '5.00', 0, false];
            yield "$name free product" => [$path, $method, '0.00', 5, false];
            yield "$name mixed items" => [$path, $method, '5.00', 0, true];
        }
    }

    #[DataProvider('positiveOrders')]
    public function test_only_the_final_total_must_be_positive(string $path, string $method, string $price, int $shipping, bool $mixed): void
    {
        [$payload, $url, $cart, $stock] = $this->prepare($path, $method, $price, $shipping);
        if ($mixed) {
            [$free] = $this->auditVariant(price: 0);
            $this->auditCart($cart->user, $free, 1);
        }
        $quote = $this->getJson($url)->assertOk()->assertJsonPath('total', '5.00')
            ->assertJsonPath('shipping', $shipping.'.00')->json();
        $this->postJson($path, $payload + [
            'expected_total' => $quote['total'], 'expected_currency' => $quote['currency_code'],
            'expected_cart_token' => $quote['cart_token'], 'expected_address_token' => $quote['address_token'],
        ])->assertOk();
        $this->assertDatabaseCount('sale_orders', 1);
        $this->assertDatabaseCount('sale_order_items', $mixed ? 2 : 1);
        $this->assertDatabaseCount('payments', 1);
        $this->assertDatabaseHas('payments', ['amount' => '5.00', 'currency_code' => 'USD', 'status' => 'pending']);
        $this->assertSame(9, (int) $stock->fresh()->quantity);
        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_negative_total_is_rejected_before_persistence(): void
    {
        [, , $cart, , $shipping] = $this->prepare('/api/saleOrder', 'cash', '0.00', 0);
        // In-memory only: the shipping API already prohibits negative fees.
        $shipping->cost = '-0.01';
        $this->expectException(ValidationException::class);
        app(CheckoutTotals::class)->calculate($cart, $shipping, app(CurrencyRepository::class)->base());
    }
}
