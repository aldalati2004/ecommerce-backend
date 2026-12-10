<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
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
