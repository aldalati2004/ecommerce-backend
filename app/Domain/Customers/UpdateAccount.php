<?php

namespace App\Domain\Customers;

use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\ValidationException;

final class UpdateAccount
{
    public function update(User $user, array $attributes): void
    {
        try {
            $user->update($attributes);
        } catch (UniqueConstraintViolationException $exception) {
            $detail = $exception->errorInfo[2] ?? '';
            foreach (['email', 'phone'] as $field) {
                if (str_contains($detail, '"users_'.$field.'_unique"')
                    || str_contains($detail, 'UNIQUE constraint failed: users.'.$field)) {
                    throw ValidationException::withMessages([$field => $field === 'phone'
                        ? __('customer_auth.phone_in_use')
                        : __('validation.unique', ['attribute' => 'email'])]);
                }
            }

            throw $exception;
        }
    }
}
