<?php

namespace Tests\Feature;

use App\Mail\CustomerEmailVerification;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class StorefrontTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_customer_can_register_sign_in_and_reach_the_cart_without_management_access(): void
    {
        $this->seed(RolePermissionSeeder::class);
        Mail::fake();
        $this->get('/')->assertOk()->assertSee('المنتجات');
        $this->get('/shop')->assertOk()->assertSee('تسجيل الدخول')->assertDontSee('data-section="cart"', false);
        $this->getJson('/api/checkout/quote')->assertUnauthorized();

        $credentials = ['email' => 'storefront-customer@example.test', 'password' => 'shop-test1'];
        $this->post('/shop/register', $credentials + [
            'f_name' => 'Test',
            'l_name' => 'Customer',
            'phone' => '0944567890',
            'password_confirmation' => $credentials['password'],
        ])->assertRedirect('/shop/verify-email');
        $customer = User::where('email', $credentials['email'])->firstOrFail();
        $this->assertTrue($customer->hasRole('user'));
        $this->assertGuest('web');
        $this->post('/shop/login', $credentials)->assertRedirect('/shop/verify-email');
        $this->assertGuest('web');
        $this->get('/shop/verify-email')->assertOk()
            ->assertSee('autocomplete="one-time-code"', false)
            ->assertSee('maxlength="12"', false)
            ->assertDontSee('inputmode="numeric"', false);
        $mail = Mail::sent(CustomerEmailVerification::class)->sole();
        $this->post('/shop/verify-email', ['email' => $credentials['email'], 'code' => $mail->code])
            ->assertRedirect('/shop/login');
        $this->assertNotNull($customer->fresh()->email_verified_at);
        $this->post('/shop/login', $credentials)->assertRedirect('/shop');
        $this->assertAuthenticatedAs($customer, 'web');
        $this->get('/shop')->assertOk()->assertSee('data-section="cart"', false)->assertSee('طلباتي');
        $this->get('/panel/owner')->assertForbidden();

        $this->post('/shop/logout')->assertRedirect('/shop');
        $this->assertGuest('web');
        Auth::forgetGuards();
        $this->post('/shop/login', $credentials)->assertRedirect('/shop');
        $this->assertAuthenticatedAs($customer, 'web');
    }

    public function test_staff_accounts_use_the_management_login(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $owner = User::factory()->create()->assignRole('super_admin');
        $credentials = ['email' => $owner->email, 'password' => 'password'];

        $this->from('/shop/login')->post('/shop/login', $credentials)
            ->assertRedirect('/shop/login')->assertSessionHasErrors('email');
        $this->assertGuest('web');
        $this->post('/panel/login', $credentials)->assertRedirect('/panel');
    }

    public function test_customer_registration_ends_the_previous_management_session_in_the_same_browser(): void
    {
        $this->seed(RolePermissionSeeder::class);
        Mail::fake();
        $owner = User::factory()->create()->assignRole('super_admin');
        $this->post('/panel/login', ['email' => $owner->email, 'password' => 'password'])->assertRedirect('/panel');
        $this->get('/panel/owner')->assertOk();
        $this->get('/shop')->assertOk()->assertDontSee('لوحة الإدارة');
        $this->assertAuthenticatedAs($owner, 'web');

        $email = 'switch-session@example.test';
        $this->post('/shop/register', [
            'f_name' => 'Test',
            'l_name' => 'Customer',
            'email' => $email,
            'phone' => '0944567890',
            'password' => 'shop-test1',
            'password_confirmation' => 'shop-test1',
        ])->assertRedirect('/shop/verify-email');

        $this->assertGuest('web');
        $this->get('/panel/owner')->assertRedirect('/panel/login');
        $this->getJson('/api/admin/stores', ['X-Panel-Session' => '1', 'Referer' => url('/panel/owner')])
            ->assertUnauthorized();
        $customer = User::where('email', $email)->firstOrFail();
        $this->assertSame(['user'], $customer->getRoleNames()->all());
    }

    public function test_customer_login_ends_the_previous_management_session_even_if_credentials_are_wrong(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $owner = User::factory()->create()->assignRole('super_admin');
        $this->post('/panel/login', ['email' => $owner->email, 'password' => 'password'])->assertRedirect('/panel');

        $this->from('/shop/login')->post('/shop/login', ['email' => 'wrong@example.test', 'password' => 'invalid'])
            ->assertRedirect('/shop/login')->assertSessionHasErrors('email');
        $this->assertGuest('web');
        $this->get('/panel/owner')->assertRedirect('/panel/login');
    }
}
