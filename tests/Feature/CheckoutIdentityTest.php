<?php

namespace Tests\Feature;

use App\Models\OrderNotification;
use App\Models\PaymentMethod;
use App\Models\Specification;
use App\Models\Store;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Audit\Support\AuditFixtures;
use Tests\TestCase;

class CheckoutIdentityTest extends TestCase
{
    use AuditFixtures, RefreshDatabase;

    public function test_reassignment_respects_usage_across_branches_and_preserves_reporting(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $this->auditSeedCurrency();
        $owner = $this->auditUser()->assignRole('super_admin');
        [$variant, $stock, $product] = $this->auditVariant();
        [, , $target] = $this->auditVariant();
        $product->update(['description' => 'Original']);
        $target->update(['description' => 'Target']);
        $edit = "/api/updateVariant/{$variant->id}";
        $move = ['product_id' => $target->id];
        $second = Store::where('slug', Store::DEFAULT_SLUG)->sole()->branches()->create(['name' => 'Second', 'slug' => 'second']);
        $stock->forceFill(['branch_id' => $second->id])->save();
        $this->asUser($owner)->putJson($edit, $move)->assertUnprocessable()->assertJsonValidationErrors('product_id');
        $stock->delete();
        $buyer = $this->auditUser();
        $this->auditCart($buyer, $variant, 1);
        $this->putJson($edit, $move)->assertUnprocessable()->assertJsonValidationErrors('product_id');
        $stock = $variant->inventory()->create(['quantity' => 2]);
        $order = $this->asUser($buyer)->postJson('/api/saleOrder', [
            'address_id' => $this->auditAddress($buyer)->id,
            'shipping_method_id' => $this->auditShipping()->id,
            'payment_method_id' => PaymentMethod::where('name', 'cash')->firstOrFail()->id,
        ])->assertOk()->json('order.id');
        $this->asUser($owner)->patchJson('/api/payments/'.\App\Models\Payment::sole()->id.'/confirm', [
            'amount' => '60.00', 'currency_code' => 'USD',
        ])->assertOk();
        $stock->delete();
        $this->putJson($edit, $move)->assertUnprocessable()->assertJsonValidationErrors('product_id');
        $this->putJson($edit, ['product_id' => $product->id, 'price' => '70', 'sku' => 'NEW'])->assertOk();
        $this->assertDatabaseHas('sale_order_items', [
            'sale_order_id' => $order, 'product_name' => $product->name, 'sku' => $variant->sku, 'unit_price' => 50,
        ]);
        $this->travel(1)->day();
        $this->getJson('/api/admin/overview?period=7d&currency=USD')->assertOk()
            ->assertJsonPath('top_products.0.id', $product->id)->assertJsonPath('top_products.0.units', 1);
        $new = $this->postJson('/api/storevariant', ['product_id' => $product->id, 'sku' => 'UNUSED', 'price' => '12.00'])
            ->assertOk()->json('variant.id');
        $this->putJson("/api/updateVariant/{$new}", $move + ['price' => '12.50'])->assertOk()->assertJsonPath('variant.product_id', $target->id);
    }

    public static function methods(): array
    {
        return [['/api/saleOrder'], ['/api/sham-cash/checkout']];
    }

    #[DataProvider('methods')]
    public function test_cart_identity_survives_reordering_but_rejects_changed_lines_and_replay(string $path): void
    {
        $this->auditSeedCurrency();
        $buyer = $this->auditUser();
        [$variant, $stock, $product] = $this->auditVariant();
        [$other, $otherStock, $otherProduct] = $this->auditVariant();
        $cart = $this->auditCart($buyer, $variant, 2);
        $item = $cart->cartitems()->sole();
        $color = Specification::create(['name' => 'Color']);
        $size = Specification::create(['name' => 'Capacity']);
        $blue = $variant->VariantSpecifications()->create(['specification_id' => $color->id, 'value' => 'Blue']);
        $capacity = $variant->VariantSpecifications()->create(['specification_id' => $size->id, 'value' => '64GB']);
        $payload = [
            'address_id' => $this->auditAddress($buyer)->id,
            'shipping_method_id' => $this->auditShipping()->id,
        ];
        if ($path === '/api/sham-cash/checkout') {
            PaymentMethod::where('code', PaymentMethod::SHAM_CASH)->sole()
                ->forceFill(['is_active' => true, 'qr_path' => 'fixture.png'])->save();
        } else {
            $payload['payment_method_id'] = PaymentMethod::where('name', 'cash')->firstOrFail()->id;
        }
        $this->asUser($buyer)->withHeader('X-Currency', 'USD');
        $quoteUrl = '/api/checkout/quote?'.http_build_query($payload);
        $quote = $this->getJson($quoteUrl)->assertOk()->json();
        $token = $this->getJson('/api/Cartuser')->assertOk()->json('data.cart_token');
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $token);
        $this->assertSame($token, $quote['cart_token']);
        $payload += [
            'expected_cart_token' => $token, 'expected_total' => $quote['total'],
            'expected_currency' => 'USD', 'expected_address_token' => $quote['address_token'],
        ];
        $reject = function () use ($path, $payload, $item, $stock, $otherStock) {
            $this->postJson($path, $payload)->assertUnprocessable()->assertJsonValidationErrors('expected_cart_token');
            foreach (['sale_orders', 'sale_order_items', 'payments', 'invoices'] as $table) {
                $this->assertDatabaseCount($table, 0);
            }
            $this->assertSame(0, OrderNotification::count());
            $this->assertDatabaseCount('cart_items', 1);
            $this->assertDatabaseHas('cart_items', $item->only(['id', 'quantity', 'product_variant_id']));
            $this->assertSame(10, (int) $stock->fresh()->quantity);
            $this->assertSame(10, (int) $otherStock->fresh()->quantity);
        };
        // Simulate catalog writes outside the guarded admin endpoint.
        foreach ([
            [$variant, 'product_id', $otherProduct->id], [$product, 'name', 'Renamed'],
            [$variant, 'sku', 'SKU-CHANGED'], [$blue, 'value', 'Red'], [$capacity, 'value', '128GB'],
            [$color, 'name', 'Finish'], [$item, 'product_variant_id', $other->id],
            [$variant, 'price', '50.01'], [$item, 'quantity', 3],
        ] as [$model, $field, $value]) {
            $original = $model->$field;
            $model->update([$field => $value]);
            $reject();
            $model->update([$field => $original]);
        }
        $this->withHeader('X-Currency', 'SYP');
        $reject();
        $this->withHeader('X-Currency', 'USD');
        $blue->delete();
        $reject();
        $variant->VariantSpecifications()->create(['specification_id' => $color->id, 'value' => 'Blue']);
        $this->assertSame($token, $this->getJson($quoteUrl)->assertOk()->json('cart_token'));
        if ($path === '/api/sham-cash/checkout') {
            $capacity->update(['value' => '256GB']);
            $reject();
            $payload['expected_cart_token'] = $this->getJson($quoteUrl)->assertOk()->json('cart_token');
            $this->assertNotSame($token, $payload['expected_cart_token']);
        }
        $this->postJson($path, $payload)->assertOk();
        $this->postJson($path, $payload)->assertUnprocessable();
        $this->assertDatabaseCount('sale_orders', 1);
        $this->assertDatabaseCount('payments', 1);
        $this->assertDatabaseCount('cart_items', 0);
        $this->assertSame(8, (int) $stock->fresh()->quantity);
    }
}
