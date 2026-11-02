<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $products = [
            [
                'category' => 'Phone',
                'brand' => 'Apple',
                'name' => 'iPhone 16 Pro',
                'description' => 'Apple iPhone 16 Pro smartphone.',
                'is_active' => true,
            ],
            [
                'category' => 'Phone',
                'brand' => 'Samsung',
                'name' => 'Samsung Galaxy S25',
                'description' => 'Samsung Galaxy S25 smartphone.',
                'is_active' => true,
            ],
            [
                'category' => 'Phone',
                'brand' => 'Xiaomi',
                'name' => 'Xiaomi 15',
                'description' => 'Xiaomi 15 smartphone.',
                'is_active' => true,
            ],
            [
                'category' => 'Laptop',
                'brand' => 'Lenovo',
                'name' => 'Lenovo ThinkPad',
                'description' => 'Lenovo ThinkPad laptop.',
                'is_active' => true,
            ],
        ];

        foreach ($products as $data) {
            $category = Category::where('name', $data['category'])->firstOrFail();
            $brand = Brand::where('name', $data['brand'])->firstOrFail();

            Product::updateOrCreate(
                [
                    'category_id' => $category->id,
                    'brand_id' => $brand->id,
                    'name' => $data['name'],
                ],
                [
                    'description' => $data['description'],
                    'is_active' => $data['is_active'],
                ]
            );
        }
    }
}
