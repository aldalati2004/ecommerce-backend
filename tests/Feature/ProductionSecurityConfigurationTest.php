<?php

namespace Tests\Feature;

use App\Models\User;
use Closure;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Sanctum;
use RuntimeException;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ProductionSecurityConfigurationTest extends TestCase
{
    use RefreshDatabase;

    public function test_production_ignores_unsafe_debug_cookie_and_sandbox_environment_values(): void
    {
        $this->loadConfiguration('production', [
            'APP_DEBUG' => 'true',
            'SESSION_SECURE_COOKIE' => 'false',
            'SESSION_HTTP_ONLY' => 'false',
            'SHAM_CASH_SANDBOX' => 'true',
            'L5_SWAGGER_GENERATE_ALWAYS' => 'true',
            'L5_SWAGGER_UI_PERSIST_AUTHORIZATION' => 'true',
        ], function () {
            $this->assertFalse(config('app.debug'));
            $this->assertTrue(config('session.secure'));
            $this->assertTrue(config('session.http_only'));
            $this->assertFalse(config('payments.sham_cash_sandbox'));
            $this->assertFalse(config('l5-swagger.defaults.generate_always'));
            $this->assertFalse(config('l5-swagger.defaults.ui.authorization.persist_authorization'));
            $this->assertSame(storage_path('app/private'), config('filesystems.disks.local.root'));
            $this->assertSame([public_path('storage') => storage_path('app/public')], config('filesystems.links'));

            Route::get('/api/__phase01_error', fn () => throw new RuntimeException('private exception details'));
            $this->getJson('/api/__phase01_error')->assertInternalServerError()
                ->assertJsonMissingPath('trace')
                ->assertJsonMissingPath('file')
                ->assertDontSee('private exception details');
        });
    }

    public function test_production_cors_accepts_only_explicit_https_origins(): void
    {
        $this->loadConfiguration('production', ['CORS_ALLOWED_ORIGINS' => ''], function () {
            $this->assertSame([], config('cors.allowed_origins'));
            $this->options('/api/stores', [], [
                'Origin' => 'https://store.example.test', 'Access-Control-Request-Method' => 'GET',
            ])->assertNoContent()->assertHeaderMissing('Access-Control-Allow-Origin');
        });
        $this->loadConfiguration('production', [
            'CORS_ALLOWED_ORIGINS' => '*, http://test.example.test, https://store.example.test, https://another.example.test/path',
        ], function () {
            $this->assertSame(['https://store.example.test'], config('cors.allowed_origins'));
            $this->options('/api/stores', [], [
                'Origin' => 'https://store.example.test', 'Access-Control-Request-Method' => 'GET',
            ])->assertNoContent()->assertHeader('Access-Control-Allow-Origin', 'https://store.example.test');
        });
    }

    public function test_development_and_isolated_sandbox_settings_remain_available(): void
    {
        $this->loadConfiguration('local', [
            'APP_DEBUG' => 'true', 'SESSION_SECURE_COOKIE' => 'false', 'SHAM_CASH_SANDBOX' => 'true',
        ], function () {
            $this->assertTrue(config('app.debug'));
            $this->assertFalse(config('session.secure'));
            $this->assertFalse(config('payments.sham_cash_sandbox'));
            $this->assertSame(['*'], config('cors.allowed_origins'));
        });
        $this->loadConfiguration('testing', ['SHAM_CASH_SANDBOX' => 'true'], function () {
            $this->assertTrue(config('payments.sham_cash_sandbox'));
            $this->assertSame(storage_path('app/private/sham-cash-sandbox'), config('filesystems.disks.local.root'));
        });
    }

    public function test_production_rejects_both_simulation_routes_even_for_an_authorized_account(): void
    {
        $this->app->instance('env', 'production');
        config(['payments.sham_cash_sandbox' => true]);
        $owner = User::factory()->create()->assignRole(Role::findOrCreate('super_admin', 'web'));
        Sanctum::actingAs($owner);

        $this->postJson('/api/admin/payment-sandbox/visa', ['scenario' => 'success'])->assertNotFound();
        $this->postJson('/api/payment-sandbox/sham-cash/1/confirm')->assertNotFound();
        $this->assertDatabaseEmpty('payments');
        $this->assertDatabaseEmpty('invoices');
    }

    private function loadConfiguration(string $environment, array $values, Closure $check): void
    {
        $this->app->instance('env', $environment);
        $server = $_SERVER;
        $process = $_ENV;
        $values['APP_ENV'] = $environment;
        foreach ($values as $key => $value) {
            $_SERVER[$key] = $_ENV[$key] = $value;
        }
        try {
            foreach (['app', 'session', 'cors', 'payments', 'filesystems', 'l5-swagger'] as $file) {
                config([$file => require config_path($file.'.php')]);
            }
            $check();
        } finally {
            $_SERVER = $server;
            $_ENV = $process;
        }
    }
}
