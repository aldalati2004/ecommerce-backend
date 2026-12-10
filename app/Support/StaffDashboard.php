<?php

namespace App\Support;

use App\Models\User;

final class StaffDashboard
{
    public static function for(User $user): ?string
    {
        if ($user->needsEmailVerification()) {
            return null;
        }

        if ($user->hasRole('super_admin')) {
            return 'owner';
        }

        if ($user->hasRole('admin') && (int) $user->store?->manager_id === $user->id) {
            return 'manager';
        }

        $role = BranchStaff::roleOf($user);
        if ($role && $user->branch_id
            && $user->store?->branches()->whereKey($user->branch_id)->exists()) {
            return BranchStaff::DASHBOARDS[$role];
        }

        return null;
    }
}
