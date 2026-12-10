<?php

namespace App\Domain\Customers;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

final class CustomerAuthCodes
{
    public const MINUTES = 10;

    private const ATTEMPTS = 5;

    public function issue(string $id, string $digest): bool
    {
        $now = now();
        $values = ['digest' => $digest, 'sent_at' => $now, 'expires_at' => $now->copy()->addMinutes(self::MINUTES), 'attempts' => 0];

        return DB::transaction(function () use ($id, $values, $now) {
            $codes = DB::table('customer_auth_codes');
            if ($codes->insertOrIgnore(['id' => $id] + $values) === 1) {
                return true;
            }

            return $codes->where('id', $id)->where('sent_at', '<=', $now->copy()->subMinute())->update($values) === 1;
        }, 3);
    }

    // Called within the transaction that applies the verified change.
    public function consume(string $id, string $digest): bool
    {
        $record = DB::table('customer_auth_codes')->where('id', $id);
        $code = (clone $record)->lockForUpdate()->first();
        if (! $code || $code->attempts >= self::ATTEMPTS || ! Carbon::parse($code->expires_at)->isFuture()) {
            return false;
        }

        if (! hash_equals($code->digest, $digest)) {
            $record->increment('attempts');

            return false;
        }

        $record->delete();

        return true;
    }

    public function invalidate(string $id, string $digest): void
    {
        DB::table('customer_auth_codes')->where('id', $id)->where('digest', $digest)->update(['expires_at' => now()]);
    }
}
