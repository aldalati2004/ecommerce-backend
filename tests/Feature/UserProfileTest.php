<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UserProfileTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(array $overrides = []): User
    {
        return User::create(array_merge([
            'f_name' => 'Test',
            'l_name' => 'User',
            'email' => 'user'.uniqid().'@example.com',
            'password' => 'password',
        ], $overrides));
    }

    public function test_update_f_name_persists_to_database(): void
    {
        $user = $this->makeUser();
        Sanctum::actingAs($user);

        $this->putJson('/api/userme', ['f_name' => 'Ahmad'])->assertOk();

        $this->assertEquals('Ahmad', $user->fresh()->f_name);
    }

    public function test_update_with_same_email_succeeds(): void
    {
        $user = $this->makeUser(['email' => 'same@example.com']);
        Sanctum::actingAs($user);

        $this->putJson('/api/userme', ['email' => 'same@example.com'])->assertOk();
        $this->assertEquals('same@example.com', $user->fresh()->email);
    }

    public function test_update_with_another_users_email_fails(): void
    {
        $user = $this->makeUser();
        $other = $this->makeUser(['email' => 'taken@example.com']);
        Sanctum::actingAs($user);

        $this->putJson('/api/userme', ['email' => 'taken@example.com'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('email');

        $this->assertNotEquals('taken@example.com', $user->fresh()->email);
    }

    public function test_update_password_is_hashed_and_login_works(): void
    {
        $user = $this->makeUser();
        Sanctum::actingAs($user);

        $this->putJson('/api/userme', [
            'current_password' => 'password',
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ])->assertOk();

        $fresh = $user->fresh();
        $this->assertNotEquals('newpassword123', $fresh->password);
        $this->assertTrue(Hash::check('newpassword123', $fresh->password));

        $login = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'newpassword123',
        ]);
        $login->assertOk()->assertJsonStructure(['Token']);
    }

    public function test_update_password_requires_confirmation(): void
    {
        $user = $this->makeUser();
        Sanctum::actingAs($user);

        $this->putJson('/api/userme', ['password' => 'newpassword123'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('password');
    }

    public function test_super_admin_can_update_user_keeping_same_email(): void
    {
        $admin = $this->makeUser();
        $admin->assignRole(Role::findOrCreate('super_admin', 'web'));
        $target = $this->makeUser(['email' => 'target@example.com']);

        Sanctum::actingAs($admin);

        $this->putJson("/api/userAdmin/{$target->id}", [
            'email' => 'target@example.com',
            'f_name' => 'NewName',
        ])->assertOk();

        $this->assertEquals('NewName', $target->fresh()->f_name);
        $this->assertEquals('target@example.com', $target->fresh()->email);
    }

    public function test_update_validates_fields(): void
    {
        $user = $this->makeUser();
        Sanctum::actingAs($user);

        $this->putJson('/api/userme', ['email' => 'not-an-email'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('email');

        $this->putJson('/api/userme', ['password' => 'short', 'password_confirmation' => 'short'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('password');
    }
}
