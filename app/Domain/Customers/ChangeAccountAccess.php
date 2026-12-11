<?php

namespace App\Domain\Customers;

use App\Models\User;
use Spatie\Permission\Models\Role;

final class ChangeAccountAccess
{
    public static function assign(User $user, Role $role, ?int $storeId, ?int $branchId): void
    {
        $user->forceFill(['store_id' => $storeId, 'branch_id' => $branchId]);
        if (! $user->isDirty(['store_id', 'branch_id'])
            && $user->getRoleNames()->all() === [$role->name]
            && $user->permissions->isEmpty()) {
            return;
        }

        $user->syncPermissions([]);
        $user->syncRoles($role);
        RevokeAuthentication::for($user);
    }
}
