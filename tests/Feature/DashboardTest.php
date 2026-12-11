<?php

namespace Tests\Feature;

use App\Models\Store;
use App\Models\User;
use App\Support\BranchStaff;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_panel_sends_each_account_to_its_own_dashboard_and_blocks_other_dashboards(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $store = Store::where('slug', 'default')->firstOrFail();
        $branch = $store->branches()->where('slug', 'main')->firstOrFail();
        $owner = User::factory()->create()->assignRole('super_admin');
        $manager = User::factory()->create()->assignRole('admin');
        $manager->forceFill(['store_id' => $store->id])->save();
        $store->forceFill(['manager_id' => $manager->id])->save();
        $cashier = User::factory()->create()->assignRole('store_staff');
        $cashier->forceFill(['store_id' => $store->id, 'branch_id' => $branch->id])->save();
        $branchManager = User::factory()->create(['store_id' => $store->id, 'branch_id' => $branch->id])->assignRole(BranchStaff::MANAGER);
        $accountant = User::factory()->create(['store_id' => $store->id, 'branch_id' => $branch->id])->assignRole(BranchStaff::ACCOUNTANT);

        $this->get('/panel/owner')->assertRedirect('/panel/login');
        $this->get('/panel/login')->assertOk()->assertSee('تسجيل الدخول');

        $users = ['owner' => $owner, 'manager' => $manager, 'branch-manager' => $branchManager, 'accountant' => $accountant, 'cashier' => $cashier];
        foreach ($users as $role => $user) {
            $this->post('/panel/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/panel');
            $this->get('/panel')->assertRedirect('/panel/'.$role);
            $panel = $this->get('/panel/'.$role)->assertOk()->assertSee('data-dashboard="'.$role.'"', false);
            if ($role === 'owner') {
                $panel->assertSee('إنشاء متجر')->assertSee('تعيين مدير المتجر')->assertSee('إضافة موظف للفرع المحدد');
            } elseif ($role === 'manager') {
                $panel->assertSee('إضافة فرع')->assertSee('إضافة موظف للفرع المحدد')->assertSee('باركود استلام شام كاش')->assertDontSee('تعيين مدير المتجر');
            } else {
                $panel->assertSee($branch->name)->assertSee('سجل الدفعات')->assertSee('الفواتير')
                    ->assertDontSee('المخزون')->assertDontSee('إعدادات المتجر')->assertDontSee('id="store"', false);
            }

            foreach (array_diff(array_keys($users), [$role]) as $otherRole) {
                $this->get('/panel/'.$otherRole)->assertForbidden();
            }

            $this->post('/panel/logout')->assertRedirect('/panel/login');
            $this->assertGuest('web');
            Auth::forgetGuards();
        }
    }

    public function test_panel_login_rejects_customers_and_unassigned_staff(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $customer = User::factory()->create()->assignRole('user');
        $employee = User::factory()->create()->assignRole('store_staff');

        foreach ([$customer, $employee] as $user) {
            $this->from('/panel/login')->post('/panel/login', ['email' => $user->email, 'password' => 'password'])
                ->assertRedirect('/panel/login')->assertSessionHasErrors('email');
            $this->assertGuest('web');
        }
    }

    public function test_dashboard_opt_in_does_not_replace_a_swagger_bearer_token(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $owner = User::factory()->create()->assignRole('super_admin');
        $token = $owner->createToken('swagger', ['*'], now()->addHour())->plainTextToken;

        $this->getJson('/api/admin/stores', ['X-Panel-Session' => '1'])->assertUnauthorized();
        $this->withToken($token)->getJson('/api/admin/stores', ['X-Panel-Session' => '1', 'Referer' => url('/api/doc')])
            ->assertOk()->assertJsonPath('0.slug', 'default');
    }

    public function test_next_panel_signs_in_only_the_assigned_store_manager_and_returns_their_scope(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $store = Store::where('slug', 'default')->firstOrFail();
        $branch = $store->branches()->create(['name' => 'West', 'slug' => 'west']);
        $other = Store::create(['name' => 'Other', 'slug' => 'other']);
        $other->branches()->create(['name' => 'Main', 'slug' => 'main']);
        $manager = User::factory()->create(['store_id' => $store->id])->assignRole('admin');
        $store->forceFill(['manager_id' => $manager->id])->save();

        $this->getJson('/api/admin/manager-session')->assertUnauthorized();

        $disallowed = [
            User::factory()->create()->assignRole('user'),
            User::factory()->create()->assignRole('super_admin'),
            User::factory()->create(['store_id' => $store->id])->assignRole('admin'),
            User::factory()->create(['store_id' => $store->id, 'branch_id' => $branch->id])->assignRole(BranchStaff::CASHIER),
        ];
        foreach ($disallowed as $user) {
            $this->postJson('/api/login', [
                'email' => $user->email, 'password' => 'password', 'audience' => 'store_manager',
            ])->assertUnauthorized()->assertJsonMissingPath('Token');
            $this->assertSame(0, $user->tokens()->count());
        }

        $token = $this->postJson('/api/login', [
            'email' => $manager->email, 'password' => 'password', 'audience' => 'store_manager',
        ])->assertOk()->json('Token');
        $this->withToken($token)->getJson('/api/admin/manager-session')->assertOk()
            ->assertJsonPath('user.id', $manager->id)->assertJsonMissingPath('user.password')
            ->assertJsonPath('role', 'admin')->assertJsonPath('store.id', $store->id)
            ->assertJsonCount(2, 'branches')->assertJsonPath('branches.1.slug', 'west');
        $this->getJson('/api/saleOrder', ['X-Store' => 'other', 'X-Branch' => 'main'])->assertForbidden();

        $store->forceFill(['manager_id' => null])->save();
        Auth::forgetGuards();
        $this->getJson('/api/admin/manager-session')->assertForbidden();
    }

    public function test_only_the_owner_can_sign_in_to_the_next_owner_panel_and_manage_stores(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $owner = User::factory()->create()->assignRole('super_admin');
        $customer = User::factory()->create()->assignRole('user');
        $store = Store::where('slug', 'default')->firstOrFail();
        $manager = User::factory()->create(['store_id' => $store->id])->assignRole('admin');
        $store->forceFill(['manager_id' => $manager->id])->save();

        $this->getJson('/api/admin/owner-session')->assertUnauthorized();
        foreach ([$customer, $manager] as $account) {
            $this->postJson('/api/login', ['email' => $account->email, 'password' => 'password', 'audience' => 'super_admin'])
                ->assertUnauthorized()->assertJsonMissingPath('Token');
        }

        $managerToken = $manager->createToken('test-manager', ['*'], now()->addHour())->plainTextToken;
        $this->withToken($managerToken)->getJson('/api/admin/owner-session')->assertForbidden();
        $this->postJson('/api/admin/stores', ['name' => 'Denied', 'slug' => 'denied'])->assertForbidden();
        $this->postJson("/api/admin/stores/{$store->id}/manager", [])->assertForbidden();
        $this->putJson("/api/admin/stores/{$store->id}/manager", ['email' => $customer->email])->assertForbidden();
        Auth::forgetGuards();
        $this->flushHeaders();

        $token = $this->postJson('/api/login', ['email' => $owner->email, 'password' => 'password', 'audience' => 'super_admin'])
            ->assertOk()->json('Token');
        $this->withToken($token)->getJson('/api/admin/owner-session')->assertOk()
            ->assertJsonPath('role', 'super_admin')->assertJsonPath('user.id', $owner->id)->assertJsonMissingPath('user.password');
        $this->getJson('/api/admin/manager-session')->assertForbidden();

        $north = $this->postJson('/api/admin/stores', ['name' => 'North Store', 'slug' => 'north-store'])
            ->assertCreated()->assertJsonPath('branches.0.slug', 'main')->json('id');
        $this->postJson("/api/admin/stores/{$north}/branches", ['name' => 'North East', 'slug' => 'east'])->assertCreated();
        $this->putJson("/api/admin/stores/{$north}/manager", ['email' => $manager->email])->assertUnprocessable();
        $this->putJson("/api/admin/stores/{$north}/manager", ['email' => $customer->email])
            ->assertOk()->assertJsonPath('manager_id', $customer->id);

        $west = $this->postJson('/api/admin/stores', ['name' => 'West Store', 'slug' => 'west-store'])->assertCreated()->json('id');
        $details = [
            'f_name' => 'New', 'l_name' => 'Manager', 'email' => 'owner-created-manager@example.test',
            'password' => 'PanelPassword123', 'password_confirmation' => 'PanelPassword123',
        ];
        $this->postJson("/api/admin/stores/{$west}/manager", $details)->assertCreated()
            ->assertJsonPath('manager.email', $details['email'])->assertJsonMissingPath('manager.password');
        $this->getJson('/api/admin/stores')->assertOk()->assertJsonCount(3)
            ->assertJsonPath('1.slug', 'north-store')->assertJsonCount(2, '1.branches');
        $this->postJson("/api/admin/stores/{$west}/manager", [...$details, 'email' => 'duplicate-manager@example.test'])
            ->assertUnprocessable();
        $this->assertDatabaseMissing('users', ['email' => 'duplicate-manager@example.test']);

        Auth::forgetGuards();
        $this->flushHeaders();
        $westToken = $this->postJson('/api/login', ['email' => $details['email'], 'password' => $details['password'], 'audience' => 'store_manager'])
            ->assertOk()->json('Token');
        $this->withToken($westToken)->getJson('/api/admin/manager-session')->assertOk()
            ->assertJsonPath('store.id', $west)->assertJsonCount(1, 'branches');
        $this->getJson('/api/admin/stores')->assertOk()->assertJsonCount(1)->assertJsonPath('0.id', $west);
        $this->getJson('/api/saleOrder', ['X-Store' => 'north-store', 'X-Branch' => 'east'])->assertForbidden();
    }
}
