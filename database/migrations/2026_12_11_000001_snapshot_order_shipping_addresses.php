<?php

use App\Domain\Orders\OrderAddressSnapshot;
use App\Models\Address;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public $withinTransaction = false;

    public function up(): void
    {
        if (! Schema::hasColumn('sale_orders', 'address_snapshot')) {
            Schema::table('sale_orders', fn (Blueprint $table) => $table->json('address_snapshot')->nullable());
        }

        // Match the original owner and include soft-deleted addresses. Preserve any snapshot already captured.
        DB::table('sale_orders')
            ->join('addresses', fn ($join) => $join
                ->on('sale_orders.address_id', '=', 'addresses.id')
                ->on('sale_orders.user_id', '=', 'addresses.user_id'))
            ->whereNull('sale_orders.address_snapshot')
            ->select('addresses.*', 'sale_orders.id as order_id')
            ->chunkById(500, function ($rows) {
                DB::transaction(function () use ($rows) {
                    foreach ($rows as $row) {
                        $attributes = (array) $row;
                        unset($attributes['order_id']);
                        $snapshot = OrderAddressSnapshot::capture((new Address)->newFromBuilder($attributes), 'backfill_current_address');
                        DB::table('sale_orders')->where('id', $row->order_id)->whereNull('address_snapshot')
                            ->update(['address_snapshot' => json_encode($snapshot, JSON_THROW_ON_ERROR)]);
                    }
                }, 3);
            }, 'sale_orders.id', 'order_id');
    }

    public function down(): void
    {
        Schema::table('sale_orders', fn (Blueprint $table) => $table->dropColumn('address_snapshot'));
    }
};
