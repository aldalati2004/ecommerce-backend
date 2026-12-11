<?php

namespace App\Domain\Customers;

use App\Mail\CustomerEmailVerification;
use App\Models\EmailVerificationCode;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Throwable;

class VerifyCustomerEmail
{
    public const CODE_LENGTH = CustomerCode::LENGTH;

    public const CODE_FORMAT = CustomerCode::FORMAT;

    private const VALID_MINUTES = 10;

    private const RESEND_SECONDS = 60;

    private const MAX_ATTEMPTS = 5;

    public function deliveryAvailable(?string $mailer = null, array $visited = []): bool
    {
        $mailer ??= config('mail.default');
        $configuration = config('mail.mailers.'.$mailer);
        $transport = $configuration['transport'] ?? null;
        if ($transport === null || $transport === 'log' || in_array($mailer, $visited, true)) {
            return false;
        }
        if ($transport === 'array') {
            return app()->environment('testing');
        }
        if ($transport === 'resend') {
            return filled($configuration['key'] ?? config('services.resend.key'));
        }
        if (in_array($transport, ['failover', 'roundrobin'], true)) {
            $children = $configuration['mailers'] ?? [];

            return $children !== [] && collect($children)->every(fn ($child) => $this->deliveryAvailable($child, [...$visited, $mailer]));
        }

        return true;
    }

    public function send(string $email, ?string $locale = null): bool
    {
        if (! $this->deliveryAvailable()) {
            return false;
        }

        $delivery = DB::transaction(function () use ($email) {
            $user = AccountIdentity::find('email', $email, lock: true);
            if (! $user?->needsEmailVerification()) {
                return null;
            }

            $record = EmailVerificationCode::find($user->id) ?? new EmailVerificationCode;
            if ($record->email === $user->email && $record->sent_at?->addSeconds(self::RESEND_SECONDS)->isFuture()) {
                return null;
            }

            do {
                $code = CustomerCode::email();
                $digest = $this->digest($user, $code);
            } while ($record->digest === $digest);
            $record->forceFill([
                'user_id' => $user->id,
                'email' => $user->email,
                'digest' => $digest,
                'sent_at' => now(),
                'expires_at' => now()->addMinutes(self::VALID_MINUTES),
                'attempts' => 0,
            ])->save();

            return [$code, $user->id, $digest, CustomerEmail::normalize($user->email)];
        }, 3);
        if ($delivery === null) {
            return false;
        }

        [$code, $userId, $digest, $destination] = $delivery;
        try {
            Mail::to($destination)->locale($locale ?? app()->getLocale())
                ->send(new CustomerEmailVerification($code, self::VALID_MINUTES));

            return true;
        } catch (Throwable $exception) {
            EmailVerificationCode::whereKey($userId)->where('digest', $digest)->update(['expires_at' => now()]);
            Log::warning('Customer email verification could not be delivered.', ['exception' => $exception::class]);

            return false;
        }
    }

    public function verify(string $email, string $code): void
    {
        $verified = DB::transaction(function () use ($email, $code) {
            $user = AccountIdentity::find('email', $email, lock: true);
            if (! $user?->needsEmailVerification()) {
                return false;
            }

            $record = EmailVerificationCode::find($user->id);
            if (! $record || $record->email !== $user->email || ! $record->expires_at->isFuture()
                || $record->attempts >= self::MAX_ATTEMPTS) {
                return false;
            }
            if (! hash_equals($record->digest, $this->digest($user, $code))) {
                $record->increment('attempts');

                return false;
            }

            $user->forceFill(['email_verified_at' => now()])->save();
            $record->delete();

            return true;
        }, 3);

        if (! $verified) {
            throw ValidationException::withMessages(['code' => __('email_verification.invalid')]);
        }
    }

    private function digest(User $user, string $code): string
    {
        return hash_hmac('sha256', $user->id.'|'.$user->email.'|'.$code, (string) config('app.key'));
    }
}
