<?php

namespace Database\Seeders;

use App\Models\PaymentMethod;
use App\Models\Store;
use Illuminate\Database\Seeder;

class PaymentMethodSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(bool $referenceOnly = false): void
    {
        $referenceOnly = $referenceOnly || ! app()->environment('local', 'testing');
        $store = Store::where('slug', Store::DEFAULT_SLUG)->firstOrFail();
        $existing = PaymentMethod::withTrashed()->withoutGlobalScope('store')->where('store_id', $store->id);
        if ($referenceOnly) {
            // The system migration supplies the inactive Sham Cash and Visa definitions.
            // Leave an existing merchant's checkout options untouched.
            if (! $existing->where(fn ($query) => $query->whereNull('code')
                ->orWhereNotIn('code', [PaymentMethod::SHAM_CASH, PaymentMethod::VISA_TEST])
                ->orWhere('is_active', true)->orWhereNotNull('deleted_at')->orWhereNotNull('qr_path'))->exists()) {
                PaymentMethod::withTrashed()->withoutGlobalScope('store')->firstOrCreate(
                    ['store_id' => $store->id, 'code' => PaymentMethod::CASH],
                    ['name' => PaymentMethod::CASH, 'description' => 'Cash on delivery (COD)', 'is_active' => true],
                );
            }

            return;
        }

        $methods = [
            'cash' => 'Cash on delivery (COD)',
            'Bank Transfer' => 'Bank transfer with manual confirmation',
        ];

        foreach ($methods as $name => $description) {
            $method = $existing->firstOrCreate(
                ['store_id' => $store->id, 'name' => $name],
                ['description' => $description, 'is_active' => true],
            );
            if ($name === PaymentMethod::CASH && $method->code === null) {
                $method->forceFill(['code' => PaymentMethod::CASH])->save();
            }
        }
    }
}
