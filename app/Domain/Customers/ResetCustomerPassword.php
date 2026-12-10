<?php

namespace App\Domain\Customers;

use App\Mail\CustomerPasswordReset;
use App\Models\User;
use App\Support\BranchStaff;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

final class ResetCustomerPassword
{
    public function __construct(private CustomerAuthCodes $codes) {}

    public function send(string $email): void
    {
        $user = User::where('email', $email)->first();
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
            Mail::to($user->email)->locale(app()->getLocale())->send(new CustomerPasswordReset($code, CustomerAuthCodes::MINUTES));
        } catch (Throwable $exception) {
            $this->codes->invalidate($id, $digest);
            Log::warning('Customer password reset email could not be delivered.', ['exception' => $exception::class]);
        }
    }

    public function reset(string $email, string $code, string $password): bool
    {
        return DB::transaction(function () use ($email, $code, $password) {
            $user = User::where('email', $email)->lockForUpdate()->first();
            if (! $this->isCustomer($user)
                || ! $this->codes->consume(CustomerCode::digest('password', (string) $user->id), $this->digest($user, $code))) {
                return false;
            }

            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            $user->tokens()->delete();

            if (config('session.driver') === 'database') {
                DB::connection(config('session.connection'))->table(config('session.table'))->where('user_id', $user->id)->delete();
            }

            return true;
        }, 3);
    }

    private function isCustomer(?User $user): bool
    {
        return $user?->hasRole('user') && ! $user->hasAnyRole(['admin', 'super_admin', ...BranchStaff::ROLES]);
    }

    private function digest(User $user, string $code): string
    {
        return CustomerCode::digest('password-reset', (string) $user->id, $user->email, $user->password, $code);
    }
}
