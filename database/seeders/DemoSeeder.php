<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use RuntimeException;

abstract class DemoSeeder extends Seeder
{
    final public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new RuntimeException('Demo data may only be seeded in local or testing environments.');
        }

        $this->seedDemo();
    }

    abstract protected function seedDemo(): void;
}
