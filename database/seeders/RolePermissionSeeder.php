<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        $adminPermissions = [
            'create users',
            'view users',
            'update users',
            'delete users',

            'create addresses',
            'view addresses',
            'update addresses',
            'delete addresses',

            'view shippingmethod',
            'create shippingmethod',
            'update shippingmethod',
            'delete shippingmethod',

            'view brands',
            'create brands',
            'update brands',
            'delete brands',

            'view categories',
            'create categories',
            'update categories',
            'delete categories',

            'view products',
            'create products',
            'update products',
            'delete products',

            'add images',
            'update images',
            'delete images',

            'view paymentMethods',
            'add paymentMethods',
            'update paymentMethods',
            'delete paymentMethods',

            'view payment',
            'confirm payment',

            'view variantProducts',
            'add variantProducts',
            'update variantProducts',
            'delete variantProducts',

            'view specification',
            'add specification',
            'update specification',
            'delete specification',

            'view variantspecification',
            'add variantspecification',
            'update variantspecification',
            'delete variantspecification',

            'view inventories',
            'add inventories',
            'update inventories',

            'view carts',

            'view saleOrder',
            'update saleOrder',

            'view invoices',

            'view currencies',
            'manage currencies',

        ];

        $userPermissions = [
            'view addresses',
            'create addresses',
            'update addresses',
        ];

        foreach (
            array_unique(array_merge(
                $adminPermissions,
                $userPermissions
            )) as $permission
        ) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web',
            ]);
        }

        $admin = Role::firstOrCreate([
            'name' => 'admin',
            'guard_name' => 'web',
        ]);

        $userRole = Role::firstOrCreate([
            'name' => 'user',
            'guard_name' => 'web',
        ]);

        $admin->syncPermissions($adminPermissions);
        $userRole->syncPermissions($userPermissions);

        Role::findOrCreate('super_admin', 'web');
        \App\Support\BranchStaff::syncPermissions();

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
}
