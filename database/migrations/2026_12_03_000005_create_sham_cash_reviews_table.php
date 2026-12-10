<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sham_cash_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('transfer_reference', 100);
            $table->decimal('required_amount', 16, 4);
            $table->char('required_currency', 3);
            $table->decimal('received_amount', 16, 4);
            $table->char('received_currency', 3);
            $table->string('reason', 32);
            $table->timestamps();
            $table->index(['payment_id', 'id']);
        });

        DB::table('payments')
            ->join('sale_orders', 'sale_orders.id', '=', 'payments.sale_order_id')
            ->whereNotNull('payments.underpaid_amount')
            ->whereNotNull('payments.transfer_reference')
            ->select('payments.id', 'payments.transfer_reference', 'payments.underpaid_amount', 'payments.currency_code', 'payments.updated_at',
                'sale_orders.total_local', 'sale_orders.total', 'sale_orders.currency_code as order_currency')
            ->chunkById(200, function ($payments) {
                DB::table('sham_cash_reviews')->insert($payments->map(fn ($payment) => [
                    'payment_id' => $payment->id,
                    'transfer_reference' => $payment->transfer_reference,
                    'required_amount' => $payment->total_local ?? $payment->total,
                    'required_currency' => $payment->order_currency,
                    'received_amount' => $payment->underpaid_amount,
                    'received_currency' => $payment->currency_code,
                    'reason' => 'underpaid',
                    'created_at' => $payment->updated_at,
                    'updated_at' => $payment->updated_at,
                ])->all());
            }, 'payments.id', 'id');
    }

    public function down(): void
    {
        Schema::dropIfExists('sham_cash_reviews');
    }
};
