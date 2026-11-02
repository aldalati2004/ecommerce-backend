<?php

namespace Database\Seeders;

use App\Models\inventory;
use App\Models\productVariant;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class InventorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
         $variants = productVariant::all();

        foreach ($variants as $variant) {
            inventory::firstOrCreate(
                ['product_variant_id' => $variant->id],
                ['quantity' => 50]
            );
        }
    }
}
