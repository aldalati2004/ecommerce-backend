<?php

namespace App\Domain\Customers;

use App\Models\User;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\LazyCollection;
use Illuminate\Validation\ValidationException;

final class AccountIdentity
{
    public static function normalizeInput(Request $request, string ...$fields): void
    {
        foreach ($fields as $field) {
            $value = $request->input($field);
            $normalized = $field === 'email' ? CustomerEmail::normalize($value) : CustomerPhone::normalize($value);
            if ($normalized !== null) {
                $request->merge([$field => $normalized]);
            }
        }
    }

    public static function emailExpression(): string
    {
        return DB::connection()->getDriverName() === 'pgsql'
            ? 'lower(btrim(email, chr(32)||chr(9)||chr(10)||chr(13)||chr(11)) COLLATE "C")'
            : 'lower(trim(email, char(32,9,10,13,11)))';
    }

    public static function find(string $field, string $value, bool $lock = false): ?User
    {
        $value = $field === 'email' ? CustomerEmail::normalize($value) : CustomerPhone::normalize($value);
        if ($value === null || $value === '') {
            return null;
        }

        $matches = self::matches($field, $value, lock: $lock)->take(2)->collect();
        $account = $matches->first();

        return $matches->count() === 1 && ! $account->trashed() ? $account : null;
    }

    public static function unique(string $field, int|string|null $except = null): Closure
    {
        return function ($attribute, $value, $fail) use ($field, $except): void {
            if ($field === 'phone' && CustomerPhone::normalize($value) !== $value) {
                $fail(__('customer_auth.invalid_phone'));

                return;
            }

            if (self::matches($field, $value, $except)->isNotEmpty()) {
                $fail(self::conflictMessage($field));
            }
        };
    }

    public static function phoneAvailable(string $phone): bool
    {
        return self::matches('phone', $phone)->isEmpty();
    }

    private static function matches(string $field, string $value, int|string|null $except = null, bool $lock = false): Collection|LazyCollection
    {
        $query = User::withTrashed()->when($except !== null, fn (Builder $query) => $query->whereKeyNot($except))
            ->orderBy('id');

        if ($field === 'email') {
            return $query->whereRaw(self::emailExpression().' = ?', [$value])->limit(2)
                ->when($lock, fn (Builder $query) => $query->lockForUpdate())->get();
        }

        // Also consider old formatting and digit-only trunk prefixes such as +96309….
        $legacy = DB::connection()->getDriverName() === 'pgsql'
            ? "phone !~ '^\\+[1-9][0-9]{5,14}$'"
            : "(substr(phone,1,1) <> '+' OR substr(phone,2) GLOB '*[^0-9]*')";

        $samePhone = fn (User $user) => CustomerPhone::normalize($user->phone) === $value;
        $matches = (clone $query)->where(fn (Builder $query) => $query->where('phone', 'like', '%'.substr($value, -4))->orWhereRaw($legacy))
            ->cursor()->filter($samePhone)->take(2);
        if (! $lock) {
            return $matches;
        }

        $ids = $matches->pluck('id')->all();
        if (count($ids) !== 1) {
            return collect();
        }

        return $query->whereKey($ids)->lockForUpdate()->get()->filter($samePhone);
    }

    public static function write(Closure $write): mixed
    {
        try {
            return $write();
        } catch (UniqueConstraintViolationException $exception) {
            $detail = $exception->errorInfo[2] ?? '';
            foreach (['email', 'phone'] as $field) {
                if (str_contains($detail, '"users_'.$field.'_unique"')
                    || str_contains($detail, 'UNIQUE constraint failed: users.'.$field)
                    || ($field === 'email' && str_contains($detail, 'users_email_normalized_unique'))) {
                    throw ValidationException::withMessages([$field => self::conflictMessage($field)]);
                }
            }

            throw $exception;
        }
    }

    private static function conflictMessage(string $field): string
    {
        return $field === 'phone' ? __('customer_auth.phone_in_use') : __('validation.unique', ['attribute' => $field]);
    }
}
