<?php

namespace Tests\Feature;

use App\Mail\CustomerEmailVerification;
use App\Models\EmailVerificationCode;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CustomerEmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    private const DETAILS = [
        'email' => 'buyer-verification@example.test',
        'password' => 'test-password',
    ];

    private function register()
    {
        $this->seed(RolePermissionSeeder::class);

        return $this->postJson('/api/reg', self::DETAILS + [
            'f_name' => 'Test',
            'l_name' => 'Buyer',
            'phone' => '0944567890',
            'password_confirmation' => self::DETAILS['password'],
        ])->assertCreated()->assertJsonPath('email_verification_required', true);
    }

    public function test_api_customer_needs_the_emailed_code_and_cannot_use_it_twice(): void
    {
        Mail::fake();
        $this->register()->assertJsonPath('verification_code_sent', true)->assertJsonMissingPath('code');
        $mail = Mail::sent(CustomerEmailVerification::class)->sole();
        $this->assertTrue($mail->hasTo(self::DETAILS['email']));
        $this->assertMatchesRegularExpression('/\A(?=.*[A-Z])(?=.*[a-z])(?=.*[0-9])(?=.*_)[A-Za-z0-9_]{12}\z/', $mail->code);
        $user = User::where('email', self::DETAILS['email'])->firstOrFail();
        $this->assertNull($user->email_verified_at);
        $this->assertNotSame($mail->code, EmailVerificationCode::findOrFail($user->id)->digest);
        $this->postJson('/api/login', self::DETAILS)->assertForbidden()
            ->assertJsonPath('code', 'email_verification_required')->assertJsonMissingPath('Token');
        $phoneLogin = ['phone' => '0944 567 890', 'password' => self::DETAILS['password'], 'audience' => 'workspace'];
        $this->postJson('/api/login', $phoneLogin)->assertForbidden()
            ->assertJsonPath('code', 'email_verification_required')
            ->assertJsonPath('verification_email', self::DETAILS['email'])
            ->assertJsonMissingPath('Token');
        $this->postJson('/api/email/verify', ['email' => 'wrong@example.test', 'code' => $mail->code])
            ->assertUnprocessable()->assertJsonValidationErrors('code');
        $wrongCase = strtr($mail->code, 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz', 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ');
        $this->postJson('/api/email/verify', ['email' => $user->email, 'code' => $wrongCase])
            ->assertUnprocessable()->assertJsonValidationErrors('code');
        $this->postJson('/api/email/verify', ['email' => $user->email, 'code' => '012345'])
            ->assertUnprocessable()->assertJsonValidationErrors('code');
        $this->assertSame(1, EmailVerificationCode::findOrFail($user->id)->attempts);
        $verification = ['email' => self::DETAILS['email'], 'code' => $mail->code];
        $this->postJson('/api/email/verify', $verification)->assertOk();
        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->assertDatabaseMissing('email_verification_codes', ['user_id' => $user->id]);
        $this->postJson('/api/email/verify', $verification)->assertUnprocessable();
        $this->postJson('/api/login', self::DETAILS)->assertOk()->assertJsonStructure(['Token']);
        $this->postJson('/api/login', $phoneLogin)->assertOk()
            ->assertJsonPath('workspace', 'shop')
            ->assertJsonPath('user.id', $user->id)
            ->assertJsonStructure(['Token']);
    }

    public function test_resend_is_limited_and_replaces_the_old_code(): void
    {
        Mail::fake();
        $this->register();
        $previous = Mail::sent(CustomerEmailVerification::class)->sole()->code;
        $data = ['email' => self::DETAILS['email']];
        $this->postJson('/api/email/resend', $data)->assertOk();
        Mail::assertSentCount(1);

        $this->travel(61)->seconds();
        $this->postJson('/api/email/resend', $data)->assertOk();
        Mail::assertSentCount(2);
        $latest = Mail::sent(CustomerEmailVerification::class)->last()->code;
        $this->postJson('/api/email/verify', $data + ['code' => $previous])->assertUnprocessable();
        $this->postJson('/api/email/verify', $data + ['code' => $latest])->assertOk();
    }

    public function test_codes_expire_and_failed_attempts_are_counted(): void
    {
        Mail::fake();
        $this->register();
        $code = Mail::sent(CustomerEmailVerification::class)->sole()->code;
        $data = ['email' => self::DETAILS['email']];
        $this->travel(11)->minutes();
        $this->postJson('/api/email/verify', $data + ['code' => $code])->assertUnprocessable();
        $this->postJson('/api/email/resend', $data)->assertOk();
        $current = Mail::sent(CustomerEmailVerification::class)->last()->code;
        $incorrect = strtr($current, '0123456789', '1234567890');
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson('/api/email/verify', $data + ['code' => $incorrect])->assertUnprocessable();
        }
        $this->postJson('/api/email/verify', $data + ['code' => $current])->assertUnprocessable();
        $this->assertNull(User::where('email', self::DETAILS['email'])->value('email_verified_at'));
    }

    public function test_log_only_mailer_does_not_claim_delivery_or_block_legacy_accounts(): void
    {
        config(['mail.default' => 'log']);
        Mail::fake();
        $this->register()->assertJsonPath('verification_code_sent', false);
        $this->postJson('/api/email/resend', ['email' => self::DETAILS['email']])->assertStatus(503);
        $this->assertDatabaseCount('email_verification_codes', 0);
        Mail::assertNothingSent();

        $legacy = User::factory()->create(['email_verified_at' => null]);
        $this->postJson('/api/login', ['email' => $legacy->email, 'password' => 'password'])->assertOk();
    }

    public function test_resend_requires_an_api_key_before_accepting_resend_requests(): void
    {
        config(['mail.default' => 'resend', 'services.resend.key' => null]);
        Mail::fake();

        $this->register()->assertJsonPath('verification_code_sent', false);
        $this->postJson('/api/email/resend', ['email' => self::DETAILS['email']])->assertStatus(503);
        $this->assertDatabaseCount('email_verification_codes', 0);
        Mail::assertNothingSent();
    }

    public function test_verified_customer_has_to_confirm_a_changed_email(): void
    {
        Mail::fake();
        $this->register();
        $code = Mail::sent(CustomerEmailVerification::class)->sole()->code;
        $this->postJson('/api/email/verify', ['email' => self::DETAILS['email'], 'code' => $code])->assertOk();
        $user = User::where('email', self::DETAILS['email'])->firstOrFail();
        Sanctum::actingAs($user);
        $email = 'updated-buyer@example.test';

        $this->putJson('/api/userme', ['email' => $email])->assertOk()
            ->assertJsonPath('email_verification_required', true)->assertJsonPath('verification_code_sent', true);
        $changed = $user->fresh();
        $this->assertNull($changed->email_verified_at);
        Mail::assertSent(CustomerEmailVerification::class, fn (CustomerEmailVerification $mail) => $mail->hasTo($email));
        Auth::forgetGuards();
        Sanctum::actingAs($changed);
        $this->getJson('/api/my-orders')->assertForbidden()->assertJsonPath('code', 'email_verification_required');
        $this->getJson('/api/notifications')->assertForbidden();
    }
}
