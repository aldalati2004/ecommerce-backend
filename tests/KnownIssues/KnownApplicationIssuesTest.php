<?php

namespace Tests\KnownIssues;

use App\Models\inventory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Routing\Middleware\ThrottleRequestsWithRedis;
use Illuminate\Support\Facades\Route;
use Tests\Audit\Support\AuditFixtures;
use Tests\TestCase;

class KnownApplicationIssuesTest extends TestCase
{
    use AuditFixtures, RefreshDatabase;

    public function test_auth_01_login_has_an_application_throttle(): void
    {
        $route = collect(Route::getRoutes()->get('POST'))->first(fn ($route) => $route->uri() === 'api/login');
        $this->assertNotNull($route);
        $this->assertTrue(collect($this->app['router']->gatherRouteMiddleware($route))
            ->contains(fn ($middleware) => str_starts_with($middleware, ThrottleRequests::class.':')
                || str_starts_with($middleware, ThrottleRequestsWithRedis::class.':')),
            'AUTH-01: add a verified application throttle in Phase 03.');
    }

    public function test_orders_01_historical_address_survives_a_profile_address_edit(): void
    {
        $user = $this->auditUser();
        $address = $this->auditAddress($user);
        $originalCity = $address->city;
        $order = $this->auditOrder($user, ['address' => $address]);
        $this->asUser($user);
        $this->getJson("/api/my-orders/{$order->id}")->assertOk()->assertJsonPath('address.city', $originalCity);
        $this->putJson("/api/addressuser/{$address->id}", ['city' => 'Updated city'])->assertOk();
        $this->getJson("/api/my-orders/{$order->id}")->assertOk()->assertJsonPath('address.city', $originalCity);
    }

    public function test_orders_02_cancellation_detects_missing_inventory(): void
    {
        $this->asUser($this->auditAdmin(['update saleOrder']));
        $order = $this->auditOrder($this->auditUser());
        inventory::where('product_variant_id', $order->sale_order_items()->sole()->product_variant_id)->delete();
        $response = $this->patchJson("/api/saleOrder/{$order->id}/cancel");
        $status = $response->status();
        $this->assertContains($status, [200, 409, 422], 'ORDERS-02: expected an explicit warning or a controlled inventory rejection.');
        $details = $status === 200
            ? $response->json('warnings', [])
            : ['message' => $response->json('message'), 'errors' => $response->json('errors')];
        $this->assertMatchesRegularExpression('/inventory|stock/i', json_encode($details, JSON_THROW_ON_ERROR),
            'ORDERS-02: cancellation completed without reporting missing inventory.');
        if ($status !== 200) {
            $this->assertSame('pending', $order->fresh()->status);
        }
    }
}
