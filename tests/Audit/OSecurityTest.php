<?php

namespace Tests\Audit;

use App\Models\PaymentMethod;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Audit\Support\AuditFixtures;
use Tests\TestCase;

/** Flow O: Security — mass assignment, exposed fields, tokens, paymeth visibility. */
class OSecurityTest extends TestCase
{
    use AuditFixtures, RefreshDatabase;

    public function test_paymeth_lists_inactive_methods(): void
    {
        // Finding O-1 (Step-1 claim 5b): PaymentMethosController::index returns
        // PaymentMethod::all() — inactive methods are exposed to customers.
        PaymentMethod::create(['name' => 'visible', 'is_active' => true]);
        PaymentMethod::create(['name' => 'hidden-method', 'is_active' => false]);
        $user = $this->auditUser();
        $this->asUser($user);
        $res = $this->getJson('/api/paymeth');
        $res->assertOk();
        $names = collect($res->json('data') ?? $res->json())->pluck('name');
        $this->assertFalse($names->contains('hidden-method'),
            'O-1: inactive payment method exposed to users');
    }

    public function test_register_mass_assignment_role_ignored(): void
    {
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
        $this->postJson('/api/reg', [
            'f_name' => 'MA', 'l_name' => 'U', 'email' => 'ma@example.com',
            'phone' => '0944567890',
            'password' => 'password123', 'password_confirmation' => 'password123',
            'is_admin' => true, 'role' => 'admin',
        ])->assertStatus(201);
        $u = User::where('email', 'ma@example.com')->first();
        $this->assertFalse($u->hasRole('admin'));
        $this->assertFalse((bool) ($u->is_admin ?? false));
    }

    public function test_user_update_cannot_change_role_or_id(): void
    {
        $user = $this->auditUser();
        $this->asUser($user);
        $this->putJson('/api/userme', [
            'f_name' => 'X', 'role' => 'admin', 'id' => 999,
        ]);
        $this->assertFalse($user->fresh()->hasRole('admin'));
        $this->assertNotEquals(999, $user->fresh()->id);
    }

    public function test_tokens_are_per_user_and_revocable(): void
    {
        $a = $this->auditUser();
        $b = $this->auditUser();
        $ta = $a->createToken('a')->plainTextToken;
        $tb = $b->createToken('b')->plainTextToken;
        $this->withHeader('Authorization', 'Bearer '.$ta)->getJson('/api/userme')->assertOk();
        // revoke a's token — assert at DB level (guard cache makes same-test HTTP re-check unreliable)
        $this->withHeader('Authorization', 'Bearer '.$ta)->postJson('/api/logout')->assertOk();
        $this->assertEquals(0, $a->tokens()->count());
        $this->assertEquals(1, $b->tokens()->count());
    }

    public function test_bearer_token_with_quotes_normalized(): void
    {
        // NormalizeAuthorizationHeader should accept "token" with quotes.
        $user = $this->auditUser();
        $token = $user->createToken('q')->plainTextToken;
        $res = $this->withHeader('Authorization', 'Bearer "'.$token.'"')->getJson('/api/userme');
        $res->assertOk();
    }
}
