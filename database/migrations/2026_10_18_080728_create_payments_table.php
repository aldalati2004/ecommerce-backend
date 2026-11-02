<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{

    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_order_id')
                ->constrained('sale_orders')
                ->cascadeOnDelete();
            $table->foreignId('payment_method_id')
                ->constrained('payment_methods')
                ->cascadeOnDelete();
            $table->decimal('amount', 8, 2);
            $table->enum('status', [
                'pending',
                'paid',
                'failed',
                'cancelled',
                'refunded',

            ])->default('pending');
            $table->timestamp('paid_at')
                ->nullable();
            $table->softDeletes();
            $table->timestamps();
        });
    }


    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
