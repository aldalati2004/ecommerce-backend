<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sale_orders', function (Blueprint $table) {
            $table->char('currency_code', 3)->default('USD')->after('total');
            $table->decimal('exchange_rate', 20, 8)->default(1)->after('currency_code');
            $table->decimal('total_usd', 12, 2)->nullable()->after('exchange_rate');
            $table->decimal('total_local', 16, 4)->nullable()->after('total_usd');
            $table->decimal('shipping_cost_local', 16, 4)->nullable()->after('shipping_cost');
        });
    }

    public function down(): void
    {
        Schema::table('sale_orders', function (Blueprint $table) {
            $table->dropColumn([
                'currency_code',
                'exchange_rate',
                'total_usd',
                'total_local',
                'shipping_cost_local',
            ]);
        });
    }
};
