<?php

namespace Tests\Audit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Audit\Support\AuditFixtures;
use Tests\TestCase;

/** Flow L: Validation — FormRequest rules across the API. */
class LValidationTest extends TestCase
{
    use AuditFixtures, RefreshDatabase;

    public function test_login_request_rejects_short_password(): void
    {
        // LoginRequest: password 'required|string|min:8' — a user whose password
        // is shorter than 8 chars can never log in. Document behavior.
        $this->auditUser(['email' => 'short@example.com', 'password' => '1234567']);
        $res = $this->postJson('/api/login', ['email' => 'short@example.com', 'password' => '1234567']);
        // Expected: either login works (bug: min:8 on login is wrong) or documented.
        // We assert the GAP: a valid-credential user is rejected by the rule itself.
        $this->assertSame(422, $res->status(),
            'L-1: login with valid short password was accepted — re-check LoginRequest');
    }

    public function test_register_duplicate_email_422(): void
    {
        $this->auditUser(['email' => 'dup@example.com']);
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
        $this->postJson('/api/reg', [
            'f_name' => 'D', 'l_name' => 'U', 'email' => 'dup@example.com',
            'phone' => '0944567890',
            'password' => 'password123', 'password_confirmation' => 'password123',
        ])->assertUnprocessable()->assertJsonValidationErrors('email');
    }

    public function test_update_user_same_email_accepted(): void
    {
        $user = $this->auditUser(['email' => 'me@example.com']);
        $this->asUser($user);
        $res = $this->putJson('/api/userme', [
            'f_name' => 'Me', 'l_name' => 'User', 'email' => 'me@example.com',
        ]);
        $res->assertOk();
    }

    public function test_checkout_requires_existing_address_shipping(): void
    {
        $user = $this->auditUser();
        [$variant] = $this->auditVariant();
        $this->auditCart($user, $variant, 1);
        $this->auditSeedCurrency();
        $this->asUser($user);
        $this->postJson('/api/saleOrder', [
            'address_id' => 999999, 'shipping_method_id' => 999999,
        ])->assertStatus(422);
    }

    /**
     * Finding L-1 (CONFIRMED by reading): cart_items unique(cart_id,
     * product_variant_id) prevents duplicate rows — verify at DB level.
     */
    public function test_cart_unique_variant_per_cart_enforced(): void
    {
        $user = $this->auditUser();
        [$variant] = $this->auditVariant();
        $cart = $this->auditCart($user, $variant, 1);
        $this->expectException(\Illuminate\Database\QueryException::class);
        \App\Models\CartItems::create([
            'cart_id' => $cart->id,
            'product_variant_id' => $variant->id,
            'quantity' => 1,
        ]);
    }
}
