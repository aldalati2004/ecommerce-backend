<?php

namespace App\Domain\Customers;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

final class UpdateAccount
{
    public function update(User $user, array $attributes, User $actor): User
    {
        $updated = AccountIdentity::write(fn () => DB::transaction(function () use ($user, $attributes, $actor) {
            $target = User::lockForUpdate()->findOrFail($user->id);
            if (array_key_exists('password', $attributes)) {
                if ($target->is($actor) && ! Hash::check($attributes['current_password'] ?? '', $target->password)) {
                    throw ValidationException::withMessages(['current_password' => __('validation.current_password')]);
                }

                RevokeAuthentication::for($target);
            }
            unset($attributes['current_password']);
            $target->update($attributes);

            return $target;
        }, 3));

        if ($updated->is($actor)) {
            $actor->setRawAttributes($updated->getAttributes(), true);
        }
        $updated->setRelations(array_replace($user->getRelations(), $updated->getRelations()));

        return $updated;
    }
}
