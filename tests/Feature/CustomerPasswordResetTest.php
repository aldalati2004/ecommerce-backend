<?php

namespace Tests\Feature;

use App\Domain\Customers\CustomerCode;
use App\Mail\CustomerPasswordReset;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CustomerPasswordResetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        config(['mail.default' => 'array']);
        Mail::fake();
    }

    public function test_customer_can_reset_once_and_old_sessions_and_tokens_are_revoked(): void
    {
        config(['session.driver' => 'database']);
        $user = User::factory()->create()->assignRole('user');
        $user->createToken('existing');
        DB::table('sessions')->insert(['id' => 'session-before-reset', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);

        $this->postJson('/api/password/forgot', ['email' => strtoupper($user->email)])->assertAccepted()->assertJsonMissingPath('code');
        $this->postJson('/api/password/forgot', ['email' => $user->email])->assertAccepted();
        $message = Mail::sent(CustomerPasswordReset::class)->sole();
        $this->assertMatchesRegularExpression('/\A'.CustomerCode::FORMAT.'\z/', $message->code);
        $this->assertNotSame($message->code, DB::table('customer_auth_codes')->value('digest'));

        $payload = $this->payload($user, $message->code);
        $this->postJson('/api/password/reset', $payload)->assertOk();
        $this->assertTrue(Hash::check($payload['password'], $user->fresh()->password));
        $this->assertSame(0, $user->tokens()->count());
        $this->assertDatabaseMissing('sessions', ['id' => 'session-before-reset']);
        $this->postJson('/api/password/reset', $payload)->assertUnprocessable()->assertJsonValidationErrors('code');

        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password', 'audience' => 'customer'])->assertUnauthorized();
        $this->postJson('/api/login', ['email' => $user->email, 'password' => $payload['password'], 'audience' => 'customer'])->assertOk();
    }

    public function test_staff_and_missing_accounts_receive_the_same_response_without_mail(): void
    {
        $staff = User::factory()->create()->assignRole('user', 'super_admin');
        $expected = $this->postJson('/api/password/forgot', ['email' => 'missing@example.test'])->assertAccepted()->json();
        $this->postJson('/api/password/forgot', ['email' => $staff->email])->assertAccepted()->assertExactJson($expected);
        $this->postJson('/api/password/reset', $this->payload($staff, CustomerCode::email()))
            ->assertUnprocessable()->assertJsonValidationErrors('code');
        Mail::assertNothingSent();
    }

    public function test_expired_code_and_attempts_are_enforced(): void
    {
        $user = User::factory()->create()->assignRole('user');
        $this->postJson('/api/password/forgot', ['email' => $user->email])->assertAccepted();
        $first = Mail::sent(CustomerPasswordReset::class)->sole()->code;
        $this->travel(11)->minutes();
        $this->postJson('/api/password/reset', $this->payload($user, $first))->assertUnprocessable()->assertJsonValidationErrors('code');

        $this->postJson('/api/password/forgot', ['email' => $user->email])->assertAccepted();
        $current = Mail::sent(CustomerPasswordReset::class)->last()->code;
        $wrong = $current === 'Abc_12345Xyz' ? 'Def_67890Xyz' : 'Abc_12345Xyz';
        foreach (range(1, 5) as $attempt) {
            $this->postJson('/api/password/reset', $this->payload($user, $wrong))->assertUnprocessable()->assertJsonValidationErrors('code');
        }
        $this->postJson('/api/password/reset', $this->payload($user, $current))->assertUnprocessable()->assertJsonValidationErrors('code');
        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    private function payload(User $user, string $code): array
    {
        return ['email' => $user->email, 'code' => $code, 'password' => 'new-test-password', 'password_confirmation' => 'new-test-password'];
    }
}
