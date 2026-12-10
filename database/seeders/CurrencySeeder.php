<?php

namespace Database\Seeders;

use App\Models\Currency;
use App\Models\Store;
use Illuminate\Database\Seeder;

class CurrencySeeder extends Seeder
{
    public function run(bool $referenceOnly = false): void
    {
        $referenceOnly = $referenceOnly || ! app()->environment('local', 'testing');
        $store = Store::where('slug', Store::DEFAULT_SLUG)->firstOrFail();
        $currencies = Currency::withTrashed()->withoutGlobalScope('store')->where('store_id', $store->id);
        if (! $referenceOnly || ! $currencies->exists()) {
            $currencies->firstOrCreate(['store_id' => $store->id, 'code' => 'USD'], [
                'name' => 'US Dollar',
                'name_ar' => 'دولار أمريكي',
                'symbol' => '$',
                'decimal_places' => 2,
                'rate' => 1,
                'is_base' => true,
                'is_active' => true,
            ]);
        }
        if ($referenceOnly) {
            return;
        }

        $currencies->firstOrCreate(
            ['store_id' => $store->id, 'code' => 'EUR'],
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

        $currencies->firstOrCreate(
            ['store_id' => $store->id, 'code' => 'SYP'],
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
