<?php

namespace Database\Seeders;

use App\Models\ShippingMethods;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ShippingMethodSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $methods = [
            [
                'name' => 'Express Shipping',
                'cost' => 1.50,
                'estimated_days' => 1,
            ],
            [
                'name' => 'Free Shipping',
                'cost' => 0.00,
                'estimated_days' => 5,
            ],
        ];

        foreach ($methods as $data) {
            ShippingMethods::firstOrCreate(
                ['name' => $data['name']],
                [
                    'cost' => $data['cost'],
                    'estimated_days' => $data['estimated_days'],
                ]
            );
        }
    }
}
