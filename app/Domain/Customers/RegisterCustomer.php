<?php

namespace App\Domain\Customers;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RegisterCustomer
{
    public function __construct(private VerifyRegistrationPhone $verification) {}

    public function register(array $attributes): User
    {
        $code = $attributes['phone_code'] ?? '';
        unset($attributes['phone_code']);
        $verifyPhone = $this->verification->required();
        $user = AccountIdentity::write(fn () => DB::transaction(function () use ($attributes, $code, $verifyPhone) {
            if ($verifyPhone && ! $this->verification->consume($attributes['phone'], $attributes['email'], $code)) {
                return null;
            }

            $user = new User($attributes);
            $user->forceFill(['email_verification_required' => true, 'phone_verified_at' => $verifyPhone ? now() : null])->save();

            return $user->assignRole('user');
        }, 3));

        if ($user === null) {
            throw ValidationException::withMessages(['phone_code' => __('customer_auth.invalid_sms_code')]);
        }

        return $user;
    }
}
