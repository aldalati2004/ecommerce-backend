<?php

namespace Database\Seeders;

use App\Models\Currency;
use Illuminate\Database\Seeder;

class CurrencySeeder extends Seeder
{
    public function run(): void
    {
        Currency::firstOrCreate(
            ['code' => 'USD'],
            [
                'name' => 'US Dollar',
                'name_ar' => 'دولار أمريكي',
                'symbol' => '$',
                'decimal_places' => 2,
                'rate' => 1,
                'is_base' => true,
                'is_active' => true,
            ]
        );

        Currency::firstOrCreate(
            ['code' => 'EUR'],
            [
                'name' => 'Euro',
                'name_ar' => 'يورو',
                'symbol' => '€',
                'decimal_places' => 2,
                'rate' => 0.92,
                'is_base' => false,
                'is_active' => true,
            ]
        );

        Currency::firstOrCreate(
            ['code' => 'SYP'],
            [
                'name' => 'Syrian Pound',
                'name_ar' => 'ليرة سورية',
                'symbol' => 'SYP',
                'decimal_places' => 0,
                'rate' => 13000,
                'is_base' => false,
                'is_active' => true,
            ]
        );
    }
}
