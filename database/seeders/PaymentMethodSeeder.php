<?php

namespace Database\Seeders;

use App\Models\PaymentMethod;
use Illuminate\Database\Seeder;

class PaymentMethodSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $methods = [
            'cash' => 'Cash on delivery (COD)',
            'Bank Transfer' => 'Bank transfer with manual confirmation',
        ];

        foreach ($methods as $name => $description) {
            $method = PaymentMethod::withTrashed()->firstOrCreate(
                ['name' => $name],
                ['description' => $description, 'is_active' => true],
            );
            if ($name === PaymentMethod::CASH && $method->code === null) {
                $method->forceFill(['code' => PaymentMethod::CASH])->save();
            }
        }
    }
}
