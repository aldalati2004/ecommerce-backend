<?php

namespace App\Domain\Customers;

use App\Mail\CustomerPasswordReset;
use App\Models\User;
use App\Support\BranchStaff;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

final class ResetCustomerPassword
{
    public function __construct(private CustomerAuthCodes $codes) {}

    public function send(string $email): void
    {
        $user = AccountIdentity::find('email', $email);
        if (! $this->isCustomer($user)) {
            return;
        }

        $id = CustomerCode::digest('password', (string) $user->id);
        $code = CustomerCode::email();
        $digest = $this->digest($user, $code);
        if (! $this->codes->issue($id, $digest)) {
            return;
        }

        try {
            Mail::to(CustomerEmail::normalize($user->email))->locale(app()->getLocale())->send(new CustomerPasswordReset($code, CustomerAuthCodes::MINUTES));
        } catch (Throwable $exception) {
            $this->codes->invalidate($id, $digest);
            Log::warning('Customer password reset email could not be delivered.', ['exception' => $exception::class]);
        }
    }

    public function reset(string $email, string $code, string $password): bool
    {
        return DB::transaction(function () use ($email, $code, $password) {
            $user = AccountIdentity::find('email', $email, lock: true);
            if (! $this->isCustomer($user)
                || ! $this->codes->consume(CustomerCode::digest('password', (string) $user->id), $this->digest($user, $code))) {
                return false;
            }

            $user->forceFill(['password' => $password]);
            RevokeAuthentication::for($user);

            return true;
        }, 3);
    }

    private function isCustomer(?User $user): bool
    {
        return $user?->hasRole('user') && ! $user->hasAnyRole(['admin', 'super_admin', ...BranchStaff::ROLES]);
    }

    private function digest(User $user, string $code): string
    {
        return CustomerCode::digest('password-reset', (string) $user->id, CustomerEmail::normalize($user->email), $user->password, $code);
    }
}
