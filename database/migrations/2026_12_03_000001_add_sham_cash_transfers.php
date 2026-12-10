<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payment_methods', function (Blueprint $table) {
            $table->string('code', 32)->nullable()->unique();
            $table->string('qr_path')->nullable();
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->string('sham_cash_qr_path')->nullable();
            $table->string('transfer_reference', 100)->nullable()->unique();
        });

        foreach ([
            'Sham Cash' => ['sham_cash', 'Sham Cash transfer with manual verification'],
            'Visa' => ['visa_test', 'Visa simulation for development'],
        ] as $name => [$code, $description]) {
            $methods = DB::table('payment_methods')->where('name', $name);
            if ($methods->exists()) {
                $methods->update(['code' => $code, 'description' => $description, 'is_active' => false]);
            } else {
                DB::table('payment_methods')->insert([
                    'name' => $name,
                    'code' => $code,
                    'description' => $description,
                    'is_active' => false,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropUnique(['transfer_reference']);
            $table->dropColumn(['sham_cash_qr_path', 'transfer_reference']);
        });

        Schema::table('payment_methods', function (Blueprint $table) {
            $table->dropUnique(['code']);
            $table->dropColumn(['code', 'qr_path']);
        });
    }
};
