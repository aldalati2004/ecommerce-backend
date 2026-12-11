<?php

namespace Tests\Audit;

use App\Domain\Customers\RegisterCustomer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Audit\Support\AuditFixtures;
use Tests\TestCase;

/** Flow N: Error handling — 500 vs clean 4xx, response shape consistency. */
class NErrorHandlingTest extends TestCase
{
    use AuditFixtures, RefreshDatabase;

    public function test_guest_api_requests_get_401_json_not_redirect(): void
    {
        $res = $this->getJson('/api/userme');
        $res->assertStatus(401);
        $this->assertStringContainsString('json', $res->headers->get('content-type'));
    }

    public function test_register_does_not_leak_exception_message_on_500(): void
    {
        $internal = 'Internal test storage detail';
        $this->mock(RegisterCustomer::class)
            ->shouldReceive('register')->once()->andThrow(new \RuntimeException($internal));
        $this->postJson('/api/reg', [
            'f_name' => 'Audit', 'l_name' => 'Customer', 'email' => 'unavailable@example.test',
            'phone' => '0944567890', 'password' => 'test-password', 'password_confirmation' => 'test-password',
        ])->assertInternalServerError()->assertJsonStructure(['message'])->assertDontSee($internal);
    }

    public function test_admin_order_search_does_not_500(): void
    {
        $admin = $this->auditAdmin(['view saleOrder']);
        $this->auditOrder($this->auditUser());
        $this->asUser($admin);
        $this->getJson('/api/saleOrder?filter[search]=zzz')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_my_orders_show_does_not_500(): void
    {
        $user = $this->auditUser();
        $order = $this->auditOrder($user);
        $this->asUser($user);
        $this->getJson("/api/my-orders/{$order->id}")->assertOk()
            ->assertJsonStructure(['id', 'status', 'currency_code', 'sale_order_items', 'payment', 'invoice']);
    }

    public function test_unknown_route_returns_404_json(): void
    {
        $this->getJson('/api/definitely-not-a-route')->assertStatus(404);
    }

    public function test_user_model_does_not_expose_password(): void
    {
        $user = $this->auditUser();
        $json = $user->toArray();
        $this->assertArrayNotHasKey('password', $json);
    }
}
