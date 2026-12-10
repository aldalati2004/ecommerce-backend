<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sale_order_items', function (Blueprint $table) {
            $table->char('currency_code', 3)->nullable()->after('unit_price');
            $table->decimal('exchange_rate', 20, 8)->nullable()->after('currency_code');
            $table->decimal('unit_price_local', 16, 4)->nullable()->after('exchange_rate');
        });
    }

    public function down(): void
    {
        Schema::table('sale_order_items', function (Blueprint $table) {
            $table->dropColumn(['currency_code', 'exchange_rate', 'unit_price_local']);
        });
    }
};
