<?php

namespace Tests\Feature;

use App\Models\Currency;
use App\Models\productVariant;
use App\Models\Store;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Audit\Support\AuditFixtures;
use Tests\TestCase;

class CartAdditionTest extends TestCase
{
    use AuditFixtures, RefreshDatabase;

    private function add(int $id, int $quantity, int $previous, string $price = '12.50', string $currency = 'USD'): array
    {
        return [
            'product_variant_id' => $id, 'quantity' => $quantity,
            'expected_unit_price' => $price, 'expected_currency' => $currency,
            'expected_cart_quantity' => $previous,
        ];
    }

    public function test_branch_stock_is_the_limit_for_additions_and_edits_even_above_ten(): void
    {
        $this->auditSeedCurrency();
        [$variant, $stock] = $this->auditVariant(20, 12.50);
        $this->asUser($this->auditUser());
        $id = $variant->id;
        $this->postJson('/api/Cartuser', $this->add($id, 21, 0))->assertUnprocessable();
        $this->assertDatabaseEmpty('carts');
        $previous = 0;
        foreach ([9, 10, 11, 13, 19, 20] as $quantity) {
            $this->postJson('/api/Cartuser', $this->add($id, $quantity - $previous, $previous))
                ->assertStatus($previous ? 200 : 201)->assertJsonPath('item.quantity', $quantity);
            $line = $this->getJson('/api/Cartuser')->assertOk()->assertJsonCount(1, 'data.items')
                ->assertJsonPath('data.items.0.max_quantity', 20)->assertJsonPath('data.total_quantity', $quantity)
                ->json('data.items.0.id');
            $previous = $quantity;
        }
        $this->postJson('/api/Cartuser', $this->add($id, 1, 20))->assertUnprocessable()->assertJsonPath('quantity_in_cart', 20);
        $this->putJson("/api/Cartuser/$line", ['quantity' => 21])->assertUnprocessable();
        foreach ([13, 12] as $quantity) {
            $this->putJson("/api/Cartuser/$line", ['quantity' => $quantity])->assertOk()->assertJsonPath('item.quantity', $quantity);
        }
        $stock->update(['quantity' => 9]);
        $this->getJson('/api/Cartuser')->assertJsonPath('data.items.0.quantity', 12)
            ->assertJsonPath('data.items.0.issues.0.code', 'quantity_exceeds_stock');
        $this->putJson("/api/Cartuser/$line", ['quantity' => 11])->assertUnprocessable();
        $this->assertDatabaseHas('cart_items', ['id' => $line, 'quantity' => 12]);
        $this->putJson("/api/Cartuser/$line", ['quantity' => 9])->assertOk();
        $stock->update(['quantity' => 0]);
        $this->postJson('/api/Cartuser', $this->add($id, 1, 9))->assertUnprocessable();
        $this->getJson('/api/Cartuser')->assertJsonPath('data.items.0.quantity', 9)
            ->assertJsonPath('data.items.0.issues.0.code', 'out_of_stock');
        $this->deleteJson("/api/Cartuser/$id")->assertSuccessful();
        $this->assertDatabaseEmpty('cart_items');
    }

    public function test_price_and_currency_are_paired_and_checked_against_live_rounded_values(): void
    {
        $this->auditSeedCurrency();
        [$variant] = $this->auditVariant(20, 12.50);
        $this->asUser($this->auditUser());
        $payload = $this->add($variant->id, 2, 0);
        foreach (['expected_currency', 'expected_unit_price'] as $key) {
            $this->postJson('/api/Cartuser', array_diff_key($payload, [$key => true]))->assertJsonValidationErrors($key);
        }
        $syp = ['X-Currency' => 'SYP'];
        $this->postJson('/api/Cartuser', $payload, $syp)->assertUnprocessable()->assertJsonValidationErrors('expected_unit_price');
        $variant->update(['price' => '12.51']);
        $this->postJson('/api/Cartuser', $payload)->assertUnprocessable()->assertJsonValidationErrors('expected_unit_price');
        $this->assertDatabaseEmpty('carts');
        $this->postJson('/api/Cartuser', $this->add($variant->id, 2, 0, '12.51'))->assertCreated();
        Currency::where('code', 'SYP')->update(['rate' => '101.00000000']);
        // 12.51 * 101 = 1263.51. Even a warm display cache must not authorize the old rate.
        foreach (['162630', '1263.51', '1263'] as $wrong) {
            $this->postJson('/api/Cartuser', $this->add($variant->id, 1, 2, $wrong, 'SYP'), $syp)
                ->assertUnprocessable()->assertJsonValidationErrors('expected_unit_price');
        }
        $this->assertDatabaseHas('cart_items', ['quantity' => 2]);
        $this->postJson('/api/Cartuser', $this->add($variant->id, 1, 2, '1264', 'SYP'), $syp)->assertOk();
        $this->assertDatabaseHas('cart_items', ['quantity' => 3]);
        $this->postJson('/api/Cartuser', ['product_variant_id' => $variant->id, 'quantity' => 1])
            ->assertOk()->assertJsonPath('item.quantity', 4);
    }

    public function test_previous_quantity_is_scoped_to_customer_branch_and_variant(): void
    {
        $this->auditSeedCurrency();
        [$variant, , $product] = $this->auditVariant(20, 12.50);
        $other = productVariant::create(['product_id' => $product->id, 'sku' => 'OTHER', 'price' => '12.50']);
        $other->inventory()->create(['quantity' => 4]);
        $branch = Store::where('slug', Store::DEFAULT_SLUG)->sole()->branches()->create(['name' => 'Second', 'slug' => 'second']);
        $variant->inventory()->make(['quantity' => 3])->forceFill(['branch_id' => $branch->id])->save();
        $first = $this->auditUser();
        $request = $this->add($variant->id, 9, 0);
        $this->asUser($first)->postJson('/api/Cartuser', $request)->assertCreated();
        $this->postJson('/api/Cartuser', $request)->assertUnprocessable()->assertJsonValidationErrors('expected_cart_quantity');
        $this->postJson('/api/Cartuser', $this->add($other->id, 4, 0))->assertCreated();
        $this->asUser($this->auditUser())->postJson('/api/Cartuser', $request)->assertCreated();
        $this->getJson('/api/Cartuser')->assertJsonPath('data.total_quantity', 9);
        $east = ['X-Branch' => 'second'];
        $this->asUser($first)->postJson('/api/Cartuser', $request, $east)->assertUnprocessable()->assertJsonPath('available_stock', 3);
        $this->postJson('/api/Cartuser', $this->add($variant->id, 3, 0), $east)->assertCreated();
        $this->getJson('/api/Cartuser', $east)->assertJsonPath('data.total_quantity', 3);
        $this->getJson('/api/Cartuser', ['X-Branch' => 'main'])->assertJsonPath('data.total_quantity', 13);
    }
}
