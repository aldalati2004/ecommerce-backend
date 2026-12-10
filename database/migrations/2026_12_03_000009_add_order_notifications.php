<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('store_id')->constrained()->restrictOnDelete();
            $table->foreignId('branch_id')->constrained('store_branches')->restrictOnDelete();
            $table->foreignId('sale_order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('payment_id')->nullable()->constrained()->nullOnDelete();
            $table->string('audience', 12);
            $table->string('type', 32);
            $table->string('event_key', 100);
            $table->timestamp('read_at')->nullable();
            $table->timestamp('created_at');
            $table->unique(['user_id', 'audience', 'sale_order_id', 'event_key'], 'order_notifications_recipient_event_unique');
            $table->index(['user_id', 'store_id', 'branch_id', 'audience', 'read_at'], 'order_notifications_scoped_unread');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_notifications');
    }
};
