<?php

namespace Tests\Audit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Audit\Support\AuditFixtures;
use Tests\TestCase;

/** Flow E: Addresses CRUD + ownership. */
class EAddressTest extends TestCase
{
    use AuditFixtures, RefreshDatabase;

    public function test_address_crud_for_own_user(): void
    {
        $user = $this->auditUser();
        $this->asUser($user);
        $res = $this->postJson('/api/addressuser', [
            'address_line' => 'line', 'city' => 'city',
            'country' => 'country', 'postal_code' => '1234',
        ]);
        $res->assertStatus(201);
        $id = \App\Models\Address::latest('id')->first()->id; // store returns only a message
        $this->getJson('/api/addressuser')->assertOk();
        $this->putJson("/api/addressuser/{$id}", ['city' => 'newcity'])->assertOk();
        $this->deleteJson("/api/addressuser/{$id}")->assertOk();
    }

    public function test_address_list_only_returns_own(): void
    {
        $a = $this->auditUser();
        $b = $this->auditUser();
        $this->auditAddress($a);
        $this->auditAddress($b);
        $this->auditAddress($b);
        $this->asUser($a);
        $res = $this->getJson('/api/addressuser');
        $res->assertOk();
        $payload = $res->json('data') ?? $res->json();
        $count = is_array($payload) ? count($payload) : $res->json('total', 0);
        $this->assertLessThanOrEqual(1, $count);
    }

    public function test_address_update_accepts_empty_payload(): void
    {
        // Finding E-1 (Low): UpdateAddressRequest marks every field 'sometimes',
        // so PUT {} succeeds as a no-op. Documenting actual behavior.
        $user = $this->auditUser();
        $addr = $this->auditAddress($user);
        $this->asUser($user);
        $this->putJson("/api/addressuser/{$addr->id}", [])->assertOk();
    }
}
