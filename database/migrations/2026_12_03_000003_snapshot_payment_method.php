<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->string('payment_method_name')->nullable();
            $table->string('payment_method_code', 32)->nullable();
        });

        DB::table('payments')
            ->join('payment_methods', 'payment_methods.id', '=', 'payments.payment_method_id')
            ->select('payments.id', 'payment_methods.name', 'payment_methods.code')
            ->chunkById(200, function ($payments) {
                foreach ($payments as $payment) {
                    DB::table('payments')->where('id', $payment->id)->update([
                        'payment_method_name' => $payment->name,
                        'payment_method_code' => $payment->code,
                    ]);
                }
            }, 'payments.id', 'id');
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn(['payment_method_name', 'payment_method_code']);
        });
    }
};
