<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        DB::transaction(function () {
            $this->call(RolePermissionSeeder::class, parameters: ['preserveExistingGrants' => true]);
            $this->call(CurrencySeeder::class, parameters: ['referenceOnly' => true]);
            $this->call(PaymentMethodSeeder::class, parameters: ['referenceOnly' => true]);
        }, 3);
    }
}
