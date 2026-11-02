<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $category = [
            [
                'name' => 'Phone',
                'description' => 'Smartphones and mobile phones',
            ],

            [
                'name' => 'Tablet',
                'description' => 'Tablets and iPads',
            ],

            [
                'name' => 'Laptop',
                'description' => 'Laptops and notebooks',
            ]

        ];

        foreach ($category as $cat) {
            Category::updateOrCreate(
                ['name' => $cat['name']],
                ['description' => $cat['description']]
            );
        }
    }
}
