<?php

namespace Database\Seeders;

use App\Models\Brand;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class BrandSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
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
            ]


        ];

        foreach ($brands as $brand) {
            Brand::updateOrCreate(
                ['name' => $brand['name']],
                ['description' => $brand['description']]
            );
        }
    }
}
