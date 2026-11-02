<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\productVariant;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ProductVariantSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $variants = [
            [
                'product' => 'iPhone 16 Pro',
                'sku' => 'IPHONE16PRO-256',
                'price' => 1199,
            ],

            [
                'product' => 'iPhone 16 Pro',
                'sku' => 'IPHONE16PRO-512',
                'price' => 1399.00,
            ],
            [
                'product' => 'Samsung Galaxy S25',
                'sku' => 'SAMSUNG-S25-256',
                'price' => 899.00,
            ],
            [
                'product' => 'Xiaomi 15',
                'sku' => 'XIAOMI15-256',
                'price' => 699.00,
            ],
            [
                'product' => 'Lenovo ThinkPad',
                'sku' => 'LENOVO-THINKPAD-512',
                'price' => 1099.00,
            ],
        ];

        foreach($variants as $data){
            $product = Product::where('name', $data['product'])->firstOrFail();
            productVariant::firstOrCreate(
                ['sku' => $data['sku']],
                [
                    'product_id' => $product->id,
                    'price' => $data['price'],
                ]
            );
        }
    }
}
