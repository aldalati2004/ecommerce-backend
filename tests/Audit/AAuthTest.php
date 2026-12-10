<?php

namespace Tests\Audit;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Audit\Support\AuditFixtures;
use Tests\TestCase;

/** Flow A: Auth — register, login, logout, tokens, roles. */
class AAuthTest extends TestCase
{
    use AuditFixtures, RefreshDatabase;

    public function test_register_creates_user_with_user_role_and_no_token(): void
    {
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
        $res = $this->postJson('/api/reg', [
            'f_name' => 'Reg', 'l_name' => 'User',
            'email' => 'reg@example.com', 'password' => 'password123',
            'phone' => '0944567890',
            'password_confirmation' => 'password123',
        ]);
        // Expected: 201. Gap F-A1 (PLAUSIBLE): if 'user' role missing, register 500s.
        $res->assertStatus(201);
        $this->assertTrue(User::where('email', 'reg@example.com')->first()->hasRole('user'));
    }

    public function test_register_with_role_field_does_not_escalate(): void
    {
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
        $this->postJson('/api/reg', [
            'f_name' => 'Evil', 'l_name' => 'User',
            'email' => 'evil@example.com', 'password' => 'password123',
            'phone' => '0944567890',
            'password_confirmation' => 'password123', 'role' => 'admin',
        ])->assertStatus(201);
        $this->assertFalse(User::where('email', 'evil@example.com')->first()->hasRole('admin'));
    }

    public function test_login_returns_token_and_token_works(): void
    {
        $this->auditUser(['email' => 'login@example.com', 'password' => 'password123']);
        $res = $this->postJson('/api/login', ['email' => 'login@example.com', 'password' => 'password123']);
        $res->assertStatus(200);
        $token = $res->json('Token');
        $this->assertNotEmpty($token);
        $this->withHeader('Authorization', 'Bearer '.$token)->getJson('/api/userme')->assertOk();
    }

    public function test_logout_revokes_token(): void
    {
        $user = $this->auditUser();
        $token = $user->createToken('t')->plainTextToken;
        $this->withHeader('Authorization', 'Bearer '.$token)->postJson('/api/logout')->assertOk();
        // NOTE: reusing the same token in a later request inside one PHPUnit test
        // can hit Sanctum's per-app guard cache; assert revocation at the DB level,
        // which is what actually matters in production (fresh process per request).
        $this->assertEquals(0, $user->tokens()->count(), 'Logout did not delete the access token');
    }

    public function test_login_wrong_password_fails(): void
    {
        $this->auditUser(['email' => 'x@example.com', 'password' => 'password123']);
        // LoginController returns 401 for bad credentials (not 422).
        $this->postJson('/api/login', ['email' => 'x@example.com', 'password' => 'wrongpass1'])->assertStatus(401);
    }

    /**
     * Gap A-1 (CONFIRMED by route files): no throttle middleware on /api/login or /api/reg
     * -> brute-force feasible. Expected: after N failures requests are rejected 429.
     * This test documents the absence: many rapid failures never produce 429.
     */
    public function test_login_is_not_rate_limited(): void
    {
        $this->auditUser(['email' => 'brute@example.com', 'password' => 'password123']);
        $saw429 = false;
        for ($i = 0; $i < 15; $i++) {
            $res = $this->postJson('/api/login', ['email' => 'brute@example.com', 'password' => 'badbadbad']);
            if ($res->status() === 429) {
                $saw429 = true;
                break;
            }
        }
        $this->assertFalse($saw429, 'Login unexpectedly rate-limited; update finding A-1.');
    }
}
