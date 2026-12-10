<?php

namespace Database\Seeders;

use App\Models\ShippingMethods;

class ShippingMethodSeeder extends DemoSeeder
{
    /**
     * Run the database seeds.
     */
    protected function seedDemo(): void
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
