<?php

namespace App\Domain\Customers;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class RevokeAuthentication
{
    public const SESSION_VERSION = 'account_auth_version';

    // Call in the transaction holding the affected user's row lock.
    public static function for(User $user): void
    {
        $user->forceFill([
            'auth_version' => (int) $user->auth_version + 1,
            'remember_token' => Str::random(60),
        ])->save();
        $user->tokens()->delete();

        if (config('session.driver') === 'database') {
            $sessions = DB::connection(config('session.connection'));
            if ($sessions === $user->getConnection()) {
                $sessions->table(config('session.table'))->where('user_id', $user->id)->delete();
            }
        }
    }
}
