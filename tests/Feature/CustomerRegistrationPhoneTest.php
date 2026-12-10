<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CustomerRegistrationPhoneTest extends TestCase
{
    use RefreshDatabase;

    private const SIGNUP = [
        'f_name' => 'Phone',
        'l_name' => 'Test',
        'email' => 'phone-signup@example.test',
        'password' => 'signup-test-password',
        'password_confirmation' => 'signup-test-password',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        config(['mail.default' => 'array']);
        Mail::fake();
        Http::preventStrayRequests();
    }

    public function test_phone_is_required_rejects_junk_and_normalizes_local_and_international_numbers(): void
    {
        $this->postJson('/api/reg', self::SIGNUP)->assertUnprocessable()->assertJsonValidationErrors('phone');
        $this->postJson('/api/reg', self::SIGNUP + ['phone' => '111111111'])->assertUnprocessable()->assertJsonValidationErrors('phone');
        $this->postJson('/api/reg', self::SIGNUP + ['phone' => '0999999999'])->assertUnprocessable()->assertJsonValidationErrors('phone');
        $this->postJson('/api/reg', self::SIGNUP + ['phone' => '0944 567 890'])->assertCreated();
        $this->assertDatabaseHas('users', ['email' => self::SIGNUP['email'], 'phone' => '+963944567890', 'phone_verified_at' => null]);

        $other = ['email' => 'international@example.test'] + self::SIGNUP;
        $this->postJson('/api/reg', $other + ['phone' => '+963 944 567 890'])->assertUnprocessable()->assertJsonValidationErrors('phone');
        $this->postJson('/api/reg', $other + ['phone' => '+44 121 234 5678'])->assertCreated();
        $this->assertDatabaseHas('users', ['email' => $other['email'], 'phone' => '+441212345678']);
        Http::assertNothingSent();
    }

    public function test_sms_confirmation_binds_the_code_to_the_phone_and_email(): void
    {
        config(['services.vonage' => ['verify_customer_phone' => true, 'key' => 'sms-test', 'secret' => 'fake-secret', 'sender' => 'StoreTest']]);
        $phone = '0944567890';
        $this->getJson('/api/registration/phone')->assertOk()->assertJson(['verification_required' => true]);
        $this->postJson('/api/reg', self::SIGNUP + ['phone' => $phone])->assertUnprocessable()->assertJsonValidationErrors('phone_code');
        Http::fake(['rest.nexmo.com/sms/json' => Http::response(['messages' => [['status' => '0']]])]);

        $this->postJson('/api/registration/phone/code', ['email' => self::SIGNUP['email'], 'phone' => $phone])
            ->assertAccepted()->assertJsonMissingPath('code');
        [$request] = Http::recorded()->sole();
        $this->assertSame('963944567890', $request['to']);
        preg_match('/[0-9]{6}/', $request['text'], $matches);
        $code = $matches[0];
        $this->postJson('/api/reg', ['email' => 'other@example.test'] + self::SIGNUP + ['phone' => $phone, 'phone_code' => $code])
            ->assertUnprocessable()->assertJsonValidationErrors('phone_code');
        $this->postJson('/api/reg', self::SIGNUP + ['phone' => $phone, 'phone_code' => $code])->assertCreated();
        $user = User::where('email', self::SIGNUP['email'])->sole();
        $this->assertNotNull($user->phone_verified_at);
        $this->assertNull($user->email_verified_at);
        $this->assertDatabaseCount('customer_auth_codes', 0);
    }
}
