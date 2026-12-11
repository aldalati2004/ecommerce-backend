<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SwaggerAccessTest extends TestCase
{
    use RefreshDatabase;

    private const ROUTES = ['/api/doc', '/docs', '/docs/api-docs.json', '/docs/asset/swagger-ui.css', '/api/oauth2-callback'];

    protected function setUp(): void
    {
        parent::setUp();
        config(['l5-swagger.defaults.generate_always' => false, 'l5-swagger.defaults.protected_access' => false]);
    }

    public function test_local_development_keeps_swagger_ui_json_and_assets_available(): void
    {
        $this->app->instance('env', 'local');
        $this->get('/api/doc')->assertOk()->assertSee('SwaggerUIBundle', false);
        $this->getJson('/docs/api-docs.json')->assertOk()->assertJsonStructure(['openapi', 'paths']);
        $this->get('/docs/asset/swagger-ui.css')->assertOk();
    }

    public function test_production_and_staging_hide_every_documentation_route_by_default(): void
    {
        foreach (['production', 'staging'] as $environment) {
            $this->app->instance('env', $environment);
            foreach (self::ROUTES as $uri) {
                $this->get($uri)->assertNotFound();
            }
        }
    }

    public function test_enabled_production_docs_require_a_web_session_without_accepting_bearer_tokens(): void
    {
        $this->app->instance('env', 'production');
        config(['l5-swagger.defaults.protected_access' => true]);
        foreach (self::ROUTES as $uri) {
            $this->get($uri)->assertUnauthorized();
        }

        $owner = User::factory()->create()->assignRole(Role::findOrCreate('super_admin', 'web'));
        $this->withToken($owner->createToken('fixture', ['*'], now()->addHour())->plainTextToken)->getJson('/docs/api-docs.json')->assertUnauthorized();
    }

    public function test_enabled_production_docs_forbid_customers_and_unconfirmed_administrators(): void
    {
        $this->app->instance('env', 'production');
        config(['l5-swagger.defaults.protected_access' => true]);
        $customer = User::factory()->create()->assignRole(Role::findOrCreate('user', 'web'));
        $this->actingAs($customer, 'web');
        foreach (self::ROUTES as $uri) {
            $this->get($uri)->assertForbidden();
        }

        $unconfirmed = User::factory()->unverified()->create(['email_verification_required' => true])
            ->assignRole(Role::findOrCreate('super_admin', 'web'));
        $this->actingAs($unconfirmed, 'web')->getJson('/docs/api-docs.json')->assertForbidden();
    }

    public function test_enabled_production_docs_are_private_and_available_to_the_super_admin_session(): void
    {
        $this->app->instance('env', 'production');
        config(['l5-swagger.defaults.protected_access' => true]);
        $owner = User::factory()->create()->assignRole(Role::findOrCreate('super_admin', 'web'));
        $this->actingAs($owner, 'web');

        foreach (self::ROUTES as $uri) {
            $response = $this->get($uri)->assertOk();
            $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
            $this->assertStringContainsString('private', $response->headers->get('Cache-Control'));
        }

        $this->getJson('/docs/api-docs.json')->assertOk()->assertJsonStructure(['openapi', 'paths']);
        $this->get('/docs/other.json')->assertNotFound();
        $this->getJson('/docs/api-docs.json?jsonFile=other.json')->assertOk()->assertJsonStructure(['openapi', 'paths']);
        $this->get('/docs/asset/unknown.js')->assertNotFound();
    }
}
