<?php

namespace Database\Seeders;

use App\Models\Specification;

class SpecificationSeeder extends DemoSeeder
{
    /**
     * Run the database seeds.
     */
    protected function seedDemo(): void
    {
        $specifications = [
            'RAM',
            'Storage',
            'Color',

        ];
        foreach ($specifications as $name) {
            Specification::firstOrCreate([
                'name' => $name,
            ]);
        }
    }
}
