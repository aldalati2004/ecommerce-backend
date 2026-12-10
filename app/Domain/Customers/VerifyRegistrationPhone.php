<?php

namespace App\Domain\Customers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

final class VerifyRegistrationPhone
{
    public function __construct(private CustomerAuthCodes $codes) {}

    public function required(): bool
    {
        return (bool) config('services.vonage.verify_customer_phone');
    }

    public function send(string $phone, string $email): bool
    {
        $key = config('services.vonage.key');
        $secret = config('services.vonage.secret');
        $sender = config('services.vonage.sender');
        if (! $this->required() || ! filled($key) || ! filled($secret) || ! filled($sender)) {
            return false;
        }

        if (DB::table('users')->where('phone', $phone)->exists()) {
            return true;
        }

        $id = CustomerCode::digest('registration-phone', $phone);
        $code = sprintf('%06d', random_int(0, 999999));
        $digest = $this->digest($phone, $email, $code);
        if (! $this->codes->issue($id, $digest)) {
            return true;
        }

        try {
            $response = Http::asForm()->acceptJson()->withBasicAuth($key, $secret)->withoutRedirecting()->timeout(6)
                ->post('https://rest.nexmo.com/sms/json', [
                    'to' => ltrim($phone, '+'),
                    'from' => $sender,
                    'text' => __('customer_auth.sms_message', ['code' => $code, 'minutes' => CustomerAuthCodes::MINUTES]),
                    'type' => app()->isLocale('ar') ? 'unicode' : 'text',
                ]);
            if ($response->successful() && (string) $response->json('messages.0.status') === '0') {
                return true;
            }
        } catch (Throwable $exception) {
            Log::warning('Customer phone code could not be delivered.', ['exception' => $exception::class]);
        }

        $this->codes->invalidate($id, $digest);

        return false;
    }

    public function consume(string $phone, string $email, string $code): bool
    {
        return $this->codes->consume(CustomerCode::digest('registration-phone', $phone), $this->digest($phone, $email, $code));
    }

    private function digest(string $phone, string $email, string $code): string
    {
        return CustomerCode::digest('registration-sms-code', $phone, $email, $code);
    }
}
