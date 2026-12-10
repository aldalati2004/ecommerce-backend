<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->uuid('merchant_reference')->nullable()->unique();
            $table->string('provider_transaction_id', 128)->nullable()->unique();
        });

        DB::table('payments')
            ->join('payment_methods', 'payment_methods.id', '=', 'payments.payment_method_id')
            ->join('sale_orders', 'sale_orders.id', '=', 'payments.sale_order_id')
            ->where('payment_methods.code', 'sham_cash')
            ->where('sale_orders.status', 'pending')
            ->whereIn('payments.status', ['pending', 'failed'])
            ->whereNull('payments.deleted_at')
            ->whereNull('sale_orders.deleted_at')
            ->select('payments.id')
            ->chunkById(200, function ($payments) {
                foreach ($payments as $payment) {
                    DB::table('payments')->where('id', $payment->id)
                        ->update(['merchant_reference' => (string) Str::uuid()]);
                }
            }, 'payments.id', 'id');
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropUnique(['merchant_reference']);
            $table->dropUnique(['provider_transaction_id']);
            $table->dropColumn(['merchant_reference', 'provider_transaction_id']);
        });
    }
};
