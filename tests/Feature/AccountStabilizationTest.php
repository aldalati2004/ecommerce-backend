<?php

namespace Tests\Feature;

use App\Mail\CustomerEmailVerification;
use App\Mail\CustomerPasswordReset;
use App\Models\Store;
use App\Models\User;
use App\Support\BranchStaff;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class AccountStabilizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        config(['sanctum.guard' => []]);
    }

    public function test_token_expiry_uses_server_role_with_and_without_audience(): void
    {
        $this->freezeSecond();
        $store = Store::where('slug', Store::DEFAULT_SLUG)->firstOrFail();
        $owner = User::factory()->create()->assignRole('super_admin', 'user');
        $manager = User::factory()->create(['store_id' => $store->id])->assignRole('admin');
        $store->forceFill(['manager_id' => $manager->id])->save();
        $staff = User::factory()->create([
            'store_id' => $store->id, 'branch_id' => $store->branches()->firstOrFail()->id,
        ])->assignRole(BranchStaff::CASHIER);
        $customer = User::factory()->create()->assignRole('user');
        config(['sanctum.staff_token_hours' => 0, 'sanctum.customer_token_hours' => 'invalid']);

        foreach ([
            [$owner, null, null, 12], [$owner, 'customer', null, 12],
            [$owner, 'super_admin', null, 12], [$owner, 'workspace', 'owner', 12],
            [$manager, 'store_manager', null, 12], [$manager, 'workspace', 'manager', 12],
            [$staff, null, null, 12], [$staff, 'workspace', 'cashier', 12],
            [$customer, null, null, 24], [$customer, 'customer', null, 24],
            [$customer, 'workspace', 'shop', 24],
        ] as [$account, $audience, $workspace, $hours]) {
            $response = $this->login($account, $audience)->assertOk()->assertJsonStructure(['Token']);
            if ($workspace !== null) {
                $response->assertJsonPath('workspace', $workspace);
            }
            $id = explode('|', $response->json('Token'), 2)[0];
            $this->assertTrue(now()->addHours($hours)->equalTo($account->tokens()->findOrFail($id)->expires_at));
        }
        $this->login($customer, 'super_admin')->assertUnauthorized()->assertJsonMissingPath('Token');
        $this->login($staff, 'store_manager')->assertUnauthorized()->assertJsonMissingPath('Token');
        config(['sanctum.staff_token_hours' => '9']);
        $token = $this->login($staff)->assertOk()->json('Token');
        $this->assertTrue(now()->addHours(9)->equalTo($staff->tokens()->findOrFail(explode('|', $token)[0])->expires_at));
    }

    public function test_bearer_expiry_boundary_legacy_null_original_global_limit_and_logout(): void
    {
        $this->freezeSecond();
        $user = User::factory()->create()->assignRole('user');
        $token = $this->login($user, 'workspace')->assertOk()->json('Token');
        $expiry = now()->addHours(24);
        $legacy = $user->createToken('legacy');
        $this->bearer($legacy->plainTextToken, 'GET', '/api/userme')->assertUnauthorized();

        $this->travelTo($expiry->copy()->subSecond());
        $this->bearer($token, 'GET', '/api/userme')->assertOk();
        $this->travelTo($expiry);
        $this->bearer($token, 'GET', '/api/userme')->assertUnauthorized();
        $this->travel(1)->second();
        $this->bearer($token, 'GET', '/api/userme')->assertUnauthorized();
        $this->assertDatabaseHas('personal_access_tokens', ['id' => explode('|', $token)[0]]);
        $this->assertDatabaseHas('personal_access_tokens', ['id' => $legacy->accessToken->id]);

        $fresh = $this->login($user)->assertOk()->json('Token');
        $this->bearer($fresh, 'POST', '/api/logout')->assertOk();
        $this->bearer($fresh, 'GET', '/api/userme')->assertUnauthorized();
        config(['sanctum.expiration' => 5]);
        $this->bearer($token, 'GET', '/api/userme')->assertUnauthorized();
        $bounded = $this->login($user)->assertOk()->json('Token');
        $this->travel(6)->minutes();
        $this->bearer($bounded, 'GET', '/api/userme')->assertUnauthorized();
    }

    public function test_identity_normalization_for_admin_registration_manager_staff_and_profile(): void
    {
        Mail::fake();
        $owner = User::factory()->create()->assignRole('super_admin');
        $token = $this->login($owner)->assertOk()->json('Token');
        $store = Store::where('slug', Store::DEFAULT_SLUG)->firstOrFail();
        $branch = $store->branches()->firstOrFail();
        $data = [
            'f_name' => 'New', 'l_name' => 'Account', 'email' => '  New.Account@Example.test ',
            'phone' => '0944 567 890', 'password' => 'new-password', 'password_confirmation' => 'new-password',
        ];
        $id = $this->bearer($token, 'POST', '/api/userAdmin', $data)->assertCreated()->json('id');
        $this->assertDatabaseHas('users', ['id' => $id, 'phone' => '+963944567890', 'email' => 'new.account@example.test']);
        $this->bearer($token, 'POST', '/api/userAdmin', $data)->assertUnprocessable()->assertJsonValidationErrors(['email', 'phone']);
        $this->postJson('/api/reg', [...$data, 'phone' => '+963 944 567 890'])->assertUnprocessable()->assertJsonValidationErrors(['email', 'phone']);
        $this->bearer($token, 'POST', "/api/admin/stores/{$store->id}/manager", $data)->assertUnprocessable()->assertJsonValidationErrors('email');
        $staff = [...$data, 'branch_id' => $branch->id, 'role' => BranchStaff::CASHIER];
        $this->bearer($token, 'POST', "/api/admin/stores/{$store->id}/staff", $staff)->assertUnprocessable()->assertJsonValidationErrors('email');
        $archive = User::findOrFail($id);
        $archive->delete();
        $this->postJson('/api/reg', $data)->assertUnprocessable()->assertJsonValidationErrors(['email', 'phone']);
        $invalid = [...$data, 'email' => 'another@example.test', 'phone' => '111111111'];
        $this->postJson('/api/reg', $invalid)->assertUnprocessable()->assertJsonValidationErrors('phone');
        $this->bearer($token, 'POST', '/api/userAdmin', $invalid)->assertUnprocessable()->assertJsonValidationErrors('phone');
        $this->postJson('/api/reg', [...$invalid, 'phone' => '0944 123 456'])->assertCreated();
        $this->assertDatabaseHas('users', ['email' => $invalid['email'], 'phone' => '+963944123456']);
        $optional = [...$data, 'email' => 'no-phone@example.test', 'phone' => null];
        $new = $this->bearer($token, 'POST', '/api/userAdmin', $optional)->assertCreated()->json('id');
        $this->assertDatabaseHas('users', ['id' => $new, 'phone' => null]);
        $this->bearer($token, 'PUT', "/api/userAdmin/{$new}", ['email' => '  NO-PHONE@EXAMPLE.TEST '])->assertOk();
        $this->bearer($token, 'PUT', "/api/userAdmin/{$new}", ['email' => $data['email'], 'id' => $id])
            ->assertUnprocessable()->assertJsonValidationErrors('email');
        $staffId = $this->bearer($token, 'POST', "/api/admin/stores/{$store->id}/staff", [...$staff, 'email' => ' STAFF@EXAMPLE.TEST '])
            ->assertCreated()->assertJsonPath('email', 'staff@example.test')->json('id');
        $this->assertDatabaseHas('users', ['id' => $staffId, 'phone' => null]);
        $this->bearer($token, 'POST', "/api/admin/stores/{$store->id}/manager", [...$data, 'email' => ' MANAGER@EXAMPLE.TEST '])
            ->assertCreated()->assertJsonPath('manager.email', 'manager@example.test');
    }

    public function test_legacy_identity_normalization_is_repeatable_and_preserves_verification(): void
    {
        $user = User::factory()->create()->assignRole('user');
        $legacy = ['email' => ' Legacy.Case@Example.test ', 'phone' => '+9630944567890', 'phone_verified_at' => now()];
        DB::table('users')->where('id', $user->id)->update($legacy);
        $this->postJson('/api/login', ['phone' => '+963944567890', 'password' => 'password', 'audience' => 'workspace'])
            ->assertOk()->assertJsonPath('workspace', 'shop');
        $token = $this->postJson('/api/login', ['email' => '  LEGACY.CASE@EXAMPLE.TEST ', 'password' => 'password'])->assertOk()->json('Token');
        $this->bearer($token, 'PUT', '/api/userme', ['f_name' => 'Renamed'])->assertOk();
        $this->assertSame($legacy['phone'], $user->fresh()->phone);
        $this->bearer($token, 'PUT', '/api/userme', ['email' => 'LEGACY.CASE@example.test'])
            ->assertOk()->assertJsonMissingPath('email_verification_required');
        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->artisan('users:normalize-identities')->assertSuccessful();
        $this->assertSame($legacy['phone'], $user->fresh()->phone);
        $this->artisan('users:normalize-identities', ['--apply' => true])->assertSuccessful();
        $this->assertSame('+963944567890', $user->fresh()->phone);
        $this->assertNotNull($user->fresh()->phone_verified_at);
        $this->artisan('users:normalize-identities', ['--apply' => true])->expectsOutputToContain('0 account(s)')->assertSuccessful();
        $this->bearer($token, 'PUT', '/api/userme', ['phone' => '0944 123 456'])->assertOk();
        $this->assertNull($user->fresh()->phone_verified_at);
    }

    public function test_legacy_collision_blocks_lookup_delivery_and_data_changes(): void
    {
        Mail::fake();
        $migration = require database_path('migrations/2026_12_11_000003_enforce_canonical_email_uniqueness.php');
        $migration->down();
        $customer = User::factory()->create(['email' => 'fixture@example.test', 'phone' => '+963944567890'])->assignRole('user');
        $legacy = User::factory()->create()->assignRole('user');
        DB::table('users')->where('id', $legacy->id)->update([
            'email' => ' FIXTURE@Example.test ', 'phone' => '0944 567 890', 'deleted_at' => now(),
        ]);
        $this->postJson('/api/login', ['email' => $customer->email, 'password' => 'password'])->assertUnauthorized();
        $this->postJson('/api/login', ['phone' => $customer->phone, 'password' => 'password'])->assertUnauthorized();
        $neutral = $this->postJson('/api/password/forgot', ['email' => 'nobody@example.test'])->assertAccepted()->json();
        $this->postJson('/api/password/forgot', ['email' => ' FIXTURE@Example.test '])->assertAccepted()->assertExactJson($neutral);
        Mail::assertNothingSent();
        $this->artisan('users:normalize-identities', ['--apply' => true])
            ->expectsOutputToContain("Collision for email. User IDs: {$customer->id}, {$legacy->id}")
            ->expectsOutputToContain("Collision for phone. User IDs: {$customer->id}, {$legacy->id}")
            ->assertFailed();
        $this->assertSame('0944 567 890', User::withTrashed()->findOrFail($legacy->id)->phone);
        $this->expectExceptionMessage("Conflicting user IDs: {$customer->id}, {$legacy->id}");
        $migration->up();
    }

    public function test_password_self_change_and_admin_reset_revoke_existing_authentication(): void
    {
        $user = User::factory()->create()->assignRole('user');
        $owner = User::factory()->create()->assignRole('super_admin');
        $this->post('/shop/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/shop');
        $this->get('/shop/login')->assertRedirect('/shop');
        $token = $this->login($user)->assertOk()->json('Token');
        $second = $this->login($user)->assertOk()->json('Token');
        $ownerToken = $this->login($owner)->assertOk()->json('Token');
        $payload = ['password' => 'updated-password', 'password_confirmation' => 'updated-password', 'f_name' => 'Updated'];
        $this->bearer($token, 'PUT', '/api/userme', $payload)->assertUnprocessable()->assertJsonValidationErrors('current_password');
        $this->bearer($token, 'PUT', '/api/userme', [...$payload, 'current_password' => 'wrong'])->assertUnprocessable()->assertJsonValidationErrors('current_password');
        $this->bearer($token, 'PUT', '/api/userme', [...$payload, 'current_password' => 'password', 'password_confirmation' => 'wrong'])
            ->assertUnprocessable()->assertJsonValidationErrors('password');
        $this->assertSame($user->f_name, $user->fresh()->f_name);
        $this->assertTrue(Hash::check('password', $user->fresh()->password));
        $this->bearer($second, 'GET', '/api/userme')->assertOk();
        $this->bearer($token, 'PUT', "/api/userAdmin/{$owner->id}", $payload)->assertForbidden();
        $this->bearer($ownerToken, 'PUT', "/api/userAdmin/{$owner->id}", $payload)->assertUnprocessable()->assertJsonValidationErrors('current_password');
        $this->bearer($token, 'PUT', '/api/userme', [...$payload, 'current_password' => 'password'])->assertOk()->assertJsonMissingPath('user.current_password');
        $this->bearer($token, 'GET', '/api/userme')->assertUnauthorized();
        $this->bearer($second, 'GET', '/api/userme')->assertUnauthorized();
        Auth::forgetGuards();
        $this->get('/shop/login')->assertOk();
        $this->assertGuest('web');
        $this->login($user)->assertUnauthorized();
        $new = $this->login($user, password: 'updated-password')->assertOk()->json('Token');
        $this->bearer($ownerToken, 'PUT', "/api/userAdmin/{$user->id}", [
            'password' => 'admin-reset-password', 'password_confirmation' => 'admin-reset-password',
        ])->assertOk();
        $this->bearer($new, 'GET', '/api/userme')->assertUnauthorized();
        $this->bearer($ownerToken, 'GET', '/api/admin/owner-session')->assertOk();
        $this->login($user, password: 'admin-reset-password')->assertOk();
    }

    public function test_workspace_changes_revoke_both_managers_and_staff_but_identical_assignments_keep_authentication(): void
    {
        $store = Store::where('slug', Store::DEFAULT_SLUG)->firstOrFail();
        $branch = $store->branches()->firstOrFail();
        $west = $store->branches()->create(['name' => 'West', 'slug' => 'west']);
        $owner = User::factory()->create()->assignRole('super_admin');
        $first = User::factory()->create()->assignRole('user');
        $next = User::factory()->create()->assignRole('user');
        DB::table('users')->where('id', $next->id)->update(['email' => strtoupper($next->email)]);
        $ownerToken = $this->login($owner)->assertOk()->json('Token');
        $firstToken = $this->login($first)->assertOk()->json('Token');
        $nextToken = $this->login($next)->assertOk()->json('Token');
        $managerUrl = "/api/admin/stores/{$store->id}/manager";
        $this->bearer($ownerToken, 'PUT', $managerUrl, ['user_id' => $first->id])->assertOk();
        $this->bearer($firstToken, 'GET', '/api/userme')->assertUnauthorized();
        $firstManagerToken = $this->login($first, 'workspace')->assertOk()->assertJsonPath('workspace', 'manager')->json('Token');
        $this->bearer($ownerToken, 'PUT', $managerUrl, ['user_id' => $first->id])->assertOk();
        $this->bearer($firstManagerToken, 'GET', '/api/admin/manager-session')->assertOk();
        $this->bearer($ownerToken, 'PUT', $managerUrl, ['email' => ' '.strtoupper($next->email).' '])->assertOk();
        $this->bearer($firstManagerToken, 'GET', '/api/userme')->assertUnauthorized();
        $this->bearer($nextToken, 'GET', '/api/userme')->assertUnauthorized();
        $this->login($first, 'workspace')->assertOk()->assertJsonPath('workspace', 'shop');

        $staffUrl = "/api/admin/stores/{$store->id}/staff/{$first->id}";
        $this->bearer($ownerToken, 'PUT', $staffUrl, ['branch_id' => $branch->id])->assertOk();
        $session = $this->post('/panel/login', ['email' => $first->email, 'password' => 'password'])->assertRedirect('/panel');
        $cookie = config('session.cookie');
        $this->withUnencryptedCookie($cookie, $session->getCookie($cookie, false)->getValue())->withCredentials();
        Auth::forgetGuards();
        $this->get('/panel')->assertRedirect('/panel/cashier');
        $panelHeaders = ['X-Panel-Session' => '1', 'Origin' => 'http://localhost'];
        config(['sanctum.guard' => ['web'], 'sanctum.stateful' => ['localhost']]);
        Auth::forgetGuards();
        $this->getJson('/api/admin/staff-workspace', $panelHeaders)->assertOk()->assertJsonPath('workspace', 'cashier');
        config(['sanctum.guard' => []]);
        $staff = $this->login($first, 'workspace')->assertOk()->assertJsonPath('workspace', 'cashier')->json('Token');
        $this->bearer($ownerToken, 'PUT', $staffUrl, ['branch_id' => $west->id])->assertOk();
        $this->bearer($staff, 'GET', '/api/userme')->assertUnauthorized();
        config(['sanctum.guard' => ['web']]);
        Auth::forgetGuards();
        $this->getJson('/api/admin/staff-workspace', $panelHeaders)->assertUnauthorized();
        config(['sanctum.guard' => []]);
        Auth::forgetGuards();
        $this->get('/panel')->assertRedirect('/panel/login');
        $staff = $this->login($first, 'workspace')->assertOk()->assertJsonPath('workspace', 'cashier')->json('Token');
        $this->bearer($staff, 'GET', '/api/payments', headers: ['X-Branch' => $branch->slug])->assertForbidden();
        $this->bearer($staff, 'GET', '/api/payments', headers: ['X-Branch' => $west->slug])->assertOk();

        $first->givePermissionTo(Permission::findOrCreate('extra fixture permission', 'web'));
        $this->bearer($ownerToken, 'PUT', $staffUrl, ['branch_id' => $west->id])->assertOk();
        $this->bearer($staff, 'GET', '/api/userme')->assertUnauthorized();
        $this->assertFalse($first->fresh()->hasDirectPermission('extra fixture permission'));
        $staff = $this->login($first)->assertOk()->json('Token');
        $this->bearer($ownerToken, 'DELETE', $staffUrl)->assertNoContent();
        $this->bearer($staff, 'GET', '/api/userme')->assertUnauthorized();
        $this->bearer($ownerToken, 'GET', '/api/admin/owner-session')->assertOk();
    }

    public function test_recovery_uses_the_same_legacy_email_identity_and_revokes_tokens(): void
    {
        Mail::fake();
        $user = User::factory()->create()->assignRole('user');
        DB::table('users')->where('id', $user->id)->update(['email' => ' Legacy-Recovery@Example.test ']);
        $token = $this->postJson('/api/login', ['email' => 'legacy-recovery@example.test', 'password' => 'password'])
            ->assertOk()->json('Token');
        $this->postJson('/api/password/forgot', ['email' => '  LEGACY-RECOVERY@EXAMPLE.TEST  '])->assertAccepted();
        $mail = Mail::sent(CustomerPasswordReset::class)->sole();
        $this->assertTrue($mail->hasTo('legacy-recovery@example.test'));
        $payload = ['email' => ' legacy-recovery@example.test ', 'code' => $mail->code,
            'password' => 'recovered-password', 'password_confirmation' => 'recovered-password'];
        $this->postJson('/api/password/reset', $payload)->assertOk();
        $this->postJson('/api/password/reset', $payload)->assertUnprocessable()->assertJsonValidationErrors('code');
        $this->bearer($token, 'GET', '/api/userme')->assertUnauthorized();
    }

    public function test_owner_assignment_resolves_legacy_email_and_requires_fresh_authentication(): void
    {
        $user = User::factory()->create()->assignRole('user');
        $token = $this->login($user, 'workspace')->assertOk()->assertJsonPath('workspace', 'shop')->json('Token');
        DB::table('users')->where('id', $user->id)->update(['email' => ' Owner.Legacy@Example.test ']);
        $this->artisan('stores:set-owner', ['email' => ' OWNER.LEGACY@EXAMPLE.TEST '])->assertSuccessful();
        $this->bearer($token, 'GET', '/api/userme')->assertUnauthorized();
        $new = $this->login($user->fresh(), 'workspace')->assertOk()->assertJsonPath('workspace', 'owner')->json('Token');
        $this->artisan('stores:set-owner', ['email' => 'owner.legacy@example.test'])->assertSuccessful();
        $this->bearer($new, 'GET', '/api/admin/owner-session')->assertOk();
    }

    public function test_email_verification_resend_and_redemption_resolve_the_same_legacy_account(): void
    {
        Mail::fake();
        $user = User::factory()->unverified()->create(['email_verification_required' => true])->assignRole('user');
        DB::table('users')->where('id', $user->id)->update(['email' => ' Legacy-Verify@Example.test ']);
        $this->postJson('/api/email/resend', ['email' => ' legacy-verify@example.test '])->assertOk();
        $mail = Mail::sent(CustomerEmailVerification::class)->sole();
        $this->assertTrue($mail->hasTo('legacy-verify@example.test'));
        $this->postJson('/api/email/verify', ['email' => '  LEGACY-VERIFY@EXAMPLE.TEST ', 'code' => $mail->code])->assertOk();
        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->login($user->fresh(), 'workspace')->assertOk()->assertJsonPath('workspace', 'shop');
    }

    private function login(User $user, ?string $audience = null, string $password = 'password'): TestResponse
    {
        return $this->postJson('/api/login', array_filter(['email' => $user->email, 'password' => $password, 'audience' => $audience]));
    }

    private function bearer(string $token, string $method, string $uri, array $payload = [], array $headers = []): TestResponse
    {
        Auth::forgetGuards();
        Auth::shouldUse('web');

        return $this->json($method, $uri, $payload, ['Authorization' => 'Bearer '.$token, ...$headers]);
    }
}
