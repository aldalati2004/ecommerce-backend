<?php

namespace Database\Seeders;

use App\Models\Brand;

class BrandSeeder extends DemoSeeder
{
    /**
     * Run the database seeds.
     */
    protected function seedDemo(): void
    {
        $brands = [
            [
                'name' => 'Apple',
                'description' => 'Consumer electronics and technology products.',
            ],
            [
                'name' => 'Samsung',
                'description' => 'Consumer electronics and mobile devices.',
            ],
            [
                'name' => 'Xiaomi',
                'description' => 'Smartphones and electronic devices.',
            ],
            [
                'name' => 'Lenovo',
                'description' => 'Computers, laptops and electronic devices.',
            ],

        ];

        foreach ($brands as $brand) {
            Brand::updateOrCreate(
                ['name' => $brand['name']],
                ['description' => $brand['description']]
            );
        }
    }
}
