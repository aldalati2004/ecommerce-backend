<?php

namespace App\Support;

use App\Models\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

final class BranchStaff
{
    public const CASHIER = 'store_staff';

    public const MANAGER = 'branch_manager';

    public const ACCOUNTANT = 'branch_accountant';

    public const ROLES = [self::MANAGER, self::ACCOUNTANT, self::CASHIER];

    public const PERMISSIONS = [
        self::MANAGER => ['view saleOrder', 'update saleOrder', 'view invoices', 'view payment'],
        self::ACCOUNTANT => ['view invoices', 'view payment'],
        self::CASHIER => CashierAccess::PERMISSIONS,
    ];

    public const ROUTES = [
        self::MANAGER => ['orders.index', 'orders.show', 'orders.shipment', 'invoices.index', 'invoices.show', 'payments.index', 'payments.show'],
        self::ACCOUNTANT => ['invoices.index', 'invoices.show', 'payments.index', 'payments.show'],
        self::CASHIER => CashierAccess::ROUTES,
    ];

    public const DASHBOARDS = [self::MANAGER => 'branch-manager', self::ACCOUNTANT => 'accountant', self::CASHIER => 'cashier'];

    public static function roleOf(User $user): ?string
    {
        $roles = $user->getRoleNames()->intersect(self::ROLES);

        return $roles->count() === 1 ? $roles->first() : null;
    }

    public static function syncPermissions(bool $preserveExistingGrants = false): void
    {
        foreach (self::PERMISSIONS as $name => $permissions) {
            $role = Role::findOrCreate($name, 'web');
            if (! $preserveExistingGrants || $role->wasRecentlyCreated) {
                $role->syncPermissions(
                    array_map(fn (string $permission) => Permission::findOrCreate($permission, 'web'), $permissions),
                );
            }
        }
    }
}
