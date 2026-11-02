<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class VariantSpecificationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $specifications = DB::table('specifications')
            ->whereNull('deleted_at')
            ->pluck('id', 'name');

        $variants = [
            'IPHONE16PRO-256' => [
                'RAM' => '8GB',
                'Storage' => '256GB',
                'Color' => 'Natural Titanium',
            ],
            'IPHONE16PRO-512' => [
                'RAM' => '8GB',
                'Storage' => '512GB',
                'Color' => 'Black Titanium',
            ],
            'SAMSUNG-S25-256' => [
                'RAM' => '12GB',
                'Storage' => '256GB',
                'Color' => 'Navy',
            ],
            'XIAOMI15-256' => [
                'RAM' => '12GB',
                'Storage' => '256GB',
                'Color' => 'Black',
            ],
            'LENOVO-THINKPAD-512' => [
                'RAM' => '16GB',
                'Storage' => '512GB',
                'Color' => 'Black',
            ],
        ];

        foreach ($variants as $sku => $values) {
            $variant = DB::table('product_variants')
                ->where('sku', $sku)
                ->first();

            if (!$variant) {
                continue;
            }

            foreach ($values as $name => $value) {
                $specificationId = $specifications[$name] ?? null;

                if (!$specificationId) {
                    continue;
                }

                DB::table('variant_specifications')->updateOrInsert(
                    [
                        'product_variant_id' => $variant->id,
                        'specification_id' => $specificationId,
                    ],
                    [
                        'value' => $value,
                        'deleted_at' => null,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]
                );
            }
        }
    }
}
