<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Store;
use App\Models\StoreBranch;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Audit\Support\AuditFixtures;
use Tests\TestCase;

class AdminCartDetailTest extends TestCase
{
    use AuditFixtures, RefreshDatabase;

    public function test_cart_detail_and_paginated_list_share_the_cart_resource(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $buyer = $this->auditUser();
        [$variant] = $this->auditVariant();
        $cart = $this->auditCart($buyer, $variant, 2);
        $this->asUser(User::factory()->create()->assignRole('super_admin'));

        $list = $this->getJson('/api/CartAdmin')->assertOk()
            ->assertJsonStructure(['data', 'links', 'meta' => ['current_page', 'per_page', 'total']]);
        $this->getJson("/api/CartAdmin/{$cart->id}")->assertOk()
            ->assertExactJson(['data' => $list->json('data.0')])
            ->assertJsonPath('data.cart_id', $cart->id)
            ->assertJsonPath('data.cartitems.0.variant.id', $variant->id)
            ->assertJsonMissingPath('data.user.password');
    }

    public function test_detail_enforces_authentication_permission_store_and_branch(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $store = Store::where('slug', Store::DEFAULT_SLUG)->sole();
        $main = $store->branches()->where('slug', 'main')->sole();
        $east = $store->branches()->create(['name' => 'East', 'slug' => 'east']);
        $other = Store::create(['name' => 'Other', 'slug' => 'other']);
        $outside = $other->branches()->create(['name' => 'Main', 'slug' => 'main']);
        $mainCart = $this->cartFor($main);
        $eastCart = $this->cartFor($east);
        $otherCart = $this->cartFor($outside);
        $this->getJson("/api/CartAdmin/{$mainCart->id}")->assertUnauthorized();
        $this->asUser(User::factory()->create()->assignRole('user'));
        $this->getJson("/api/CartAdmin/{$mainCart->id}")->assertForbidden();

        $manager = User::factory()->create(['store_id' => $store->id])->assignRole('admin');
        $store->forceFill(['manager_id' => $manager->id])->save();
        $this->asUser($manager);
        $this->getJson("/api/CartAdmin/{$mainCart->id}")->assertOk();
        $this->getJson("/api/CartAdmin/{$eastCart->id}")->assertNotFound();
        $this->getJson("/api/CartAdmin/{$eastCart->id}", ['X-Branch' => 'east'])->assertOk();
        $this->getJson("/api/CartAdmin/{$otherCart->id}")->assertNotFound();
        $this->getJson("/api/CartAdmin/{$otherCart->id}", ['X-Store' => 'other'])->assertForbidden();

        $staff = User::factory()->create(['store_id' => $store->id, 'branch_id' => $main->id])->assignRole('store_staff');
        $staff->givePermissionTo('view carts');
        $this->asUser($staff);
        $this->getJson("/api/CartAdmin/{$mainCart->id}")->assertForbidden();
        $this->getJson("/api/CartAdmin/{$eastCart->id}", ['X-Branch' => 'east'])->assertForbidden();
    }

    private function cartFor(StoreBranch $branch): Cart
    {
        return Cart::forceCreate(['user_id' => $this->auditUser()->id, 'branch_id' => $branch->id, 'store_id' => $branch->store_id]);
    }
}
