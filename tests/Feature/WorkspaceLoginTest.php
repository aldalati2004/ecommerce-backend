<?php

namespace Tests\Feature;

use App\Models\Store;
use App\Models\User;
use App\Support\BranchStaff;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class WorkspaceLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_credentials_determine_the_workspace_and_only_staff_tokens_expire_in_twelve_hours(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $store = Store::where('slug', Store::DEFAULT_SLUG)->firstOrFail();
        $branch = $store->branches()->create(['name' => 'East', 'slug' => 'east']);
        $manager = User::factory()->create(['store_id' => $store->id])->assignRole('admin');
        $store->forceFill(['manager_id' => $manager->id])->save();
        $accounts = [
            'shop' => User::factory()->create()->assignRole('user'),
            'owner' => User::factory()->create()->assignRole('super_admin'),
            'manager' => $manager,
        ];
        foreach (BranchStaff::DASHBOARDS as $role => $workspace) {
            $accounts[$workspace] = User::factory()->create(['store_id' => $store->id, 'branch_id' => $branch->id])->assignRole($role);
        }

        foreach ($accounts as $workspace => $account) {
            $this->flushHeaders();
            Auth::forgetGuards();
            $token = $this->signIn($account, 'password')->assertOk()
                ->assertJsonPath('workspace', $workspace)->assertJsonMissingPath('user.password')->json('Token');
            $expiration = $account->tokens()->sole()->expires_at;
            if ($workspace === 'shop') {
                $this->assertNull($expiration);
                continue;
            }

            $this->assertEqualsWithDelta(now()->addHours(12)->timestamp, $expiration->timestamp, 3);
            if (in_array($workspace, BranchStaff::DASHBOARDS, true)) {
                $this->withToken($token)->getJson('/api/admin/staff-workspace')->assertOk()
                    ->assertJsonPath('workspace', $workspace)->assertJsonCount(1, 'branches')->assertJsonPath('branches.0.id', $branch->id);
                $this->getJson('/api/admin/owner-session')->assertForbidden();
                $this->getJson('/api/admin/manager-session')->assertForbidden();
            }
        }
    }

    public function test_invalid_unassigned_and_unverified_accounts_receive_no_workspace_token(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $customer = User::factory()->create()->assignRole('user');
        $unverified = User::factory()->unverified()->create(['email_verification_required' => true])->assignRole('user');
        $unassigned = User::factory()->create()->assignRole(BranchStaff::CASHIER);

        $this->signIn($customer, 'wrong-password')->assertUnauthorized()->assertJsonMissingPath('Token');
        $this->signIn($unassigned, 'password')->assertUnauthorized()->assertJsonMissingPath('Token');
        $this->signIn($unverified, 'password')->assertForbidden()->assertJsonPath('code', 'email_verification_required')->assertJsonMissingPath('Token');
        $this->assertDatabaseCount('personal_access_tokens', 0);

        $this->postJson('/api/login', ['email' => $customer->email, 'password' => 'password', 'audience' => 'customer'])
            ->assertOk()->assertJsonStructure(['Token'])->assertJsonMissingPath('workspace');
    }

    public function test_phone_login_requires_one_valid_identifier_and_does_not_open_staff_workspaces(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $customer = User::factory()->create(['phone' => '+963944567890'])->assignRole('user');
        $owner = User::factory()->create(['phone' => '+441212345678'])->assignRole(['user', 'super_admin']);
        $login = ['password' => 'password', 'audience' => 'workspace'];

        $this->postJson('/api/login', $login)->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->postJson('/api/login', $login + ['phone' => '111111111'])->assertUnprocessable()->assertJsonValidationErrors('phone');
        $this->postJson('/api/login', $login + ['phone' => $customer->phone, 'email' => $owner->email])
            ->assertUnprocessable()->assertJsonValidationErrors('phone');
        $this->postJson('/api/login', ['phone' => $customer->phone, 'password' => 'wrong-password'])
            ->assertUnauthorized()->assertJsonMissingPath('verification_email')->assertJsonMissingPath('Token');
        $this->postJson('/api/login', $login + ['phone' => '+963955678901'])->assertUnauthorized()->assertJsonMissingPath('Token');
        $this->postJson('/api/login', $login + ['phone' => $owner->phone])->assertUnauthorized()->assertJsonMissingPath('Token');
        $this->postJson('/api/login', ['audience' => 'super_admin', 'phone' => $customer->phone] + $login)
            ->assertUnauthorized()->assertJsonMissingPath('Token');
        $this->assertDatabaseCount('personal_access_tokens', 0);

        $this->signIn($owner, 'password')->assertOk()->assertJsonPath('workspace', 'owner');
        $this->postJson('/api/login', $login + ['phone' => $customer->phone])->assertOk()->assertJsonPath('workspace', 'shop');
    }

    private function signIn(User $account, string $password)
    {
        return $this->postJson('/api/login', [
            'email' => $account->email, 'password' => $password, 'audience' => 'workspace',
            'role' => 'super_admin',
        ]);
    }
}
