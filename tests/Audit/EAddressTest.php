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
        $address = $this->auditAddress($a);
        $this->auditAddress($b);
        $this->auditAddress($b);
        $this->asUser($a);
        $res = $this->getJson('/api/addressuser');
        $res->assertOk();
        $res->assertJsonCount(1, 'address')->assertJsonPath('address.0.id', $address->id);
    }

    public function test_address_update_accepts_empty_payload(): void
    {
        $user = $this->auditUser();
        $addr = $this->auditAddress($user);
        $this->asUser($user);
        $this->putJson("/api/addressuser/{$addr->id}", [])->assertOk();
        $fields = ['address_line', 'city', 'country', 'postal_code'];
        $this->assertSame($addr->only($fields), $addr->fresh()->only($fields));
    }
}
