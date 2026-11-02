<?php

namespace Database\Seeders;

use App\Models\Specification;
use Illuminate\Database\Seeder;

class SpecificationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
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
