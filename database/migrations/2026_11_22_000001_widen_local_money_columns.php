<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * payments.amount and sale_orders.total store amounts in the CUSTOMER's
     * selected (local) currency — e.g. SYP where 1 USD ~= 13,000 SYP.
     * decimal(8,2)/decimal(10,2) overflow for realistic orders; widen to match
     * the *_local snapshot columns (decimal(16,4)).
     */
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->decimal('amount', 16, 4)->change();
        });

        Schema::table('sale_orders', function (Blueprint $table) {
            $table->decimal('total', 16, 4)->change();
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->decimal('amount', 8, 2)->change();
        });

        Schema::table('sale_orders', function (Blueprint $table) {
            $table->decimal('total', 10, 2)->change();
        });
    }
};
