<?php

namespace Database\Seeders;

use App\Models\Category;

class CategorySeeder extends DemoSeeder
{
    /**
     * Run the database seeds.
     */
    protected function seedDemo(): void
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
            ],

        ];

        foreach ($category as $cat) {
            Category::updateOrCreate(
                ['name' => $cat['name']],
                ['description' => $cat['description']]
            );
        }
    }
}
