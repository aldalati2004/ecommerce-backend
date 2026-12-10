<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;

class DemoDataSeeder extends DemoSeeder
{
    use WithoutModelEvents;

    protected function seedDemo(): void
    {
        $this->call([
            RolePermissionSeeder::class,
            CurrencySeeder::class,
            AdminUserSeeder::class,
            UserSeeder::class,
            AddressSeeder::class,
            CategorySeeder::class,
            BrandSeeder::class,
            ProductSeeder::class,
            ProductVariantSeeder::class,
            SpecificationSeeder::class,
            InventorySeeder::class,
            ShippingMethodSeeder::class,
            PaymentMethodSeeder::class,
        ]);
    }
}
