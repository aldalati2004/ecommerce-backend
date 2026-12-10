<?php

namespace Database\Seeders;

use App\Models\inventory;
use App\Models\productVariant;

class InventorySeeder extends DemoSeeder
{
    /**
     * Run the database seeds.
     */
    protected function seedDemo(): void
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
