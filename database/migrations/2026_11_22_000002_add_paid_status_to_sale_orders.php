<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $statuses = ['pending', 'paid', 'shipped', 'delivered', 'cancelled'];

    public function up(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            // Laravel enum() compiles to an inline CHECK -> auto-named constraint.
            DB::statement('ALTER TABLE sale_orders DROP CONSTRAINT IF EXISTS sale_orders_status_check');
            DB::statement("ALTER TABLE sale_orders ADD CONSTRAINT sale_orders_status_check CHECK (status IN ('pending','paid','shipped','delivered','cancelled'))");

            return;
        }

        // sqlite/mysql: re-declare the enum column so the check includes 'paid'.
        Schema::table('sale_orders', function (Blueprint $table) {
            $table->enum('status', $this->statuses)->default('pending')->change();
        });
    }

    public function down(): void
    {
        $old = ['pending', 'shipped', 'delivered', 'cancelled'];

        if (DB::getDriverName() === 'pgsql') {
            // 'paid' rows must be remapped before the constraint shrinks.
            DB::table('sale_orders')->where('status', 'paid')->update(['status' => 'pending']);
            DB::statement('ALTER TABLE sale_orders DROP CONSTRAINT IF EXISTS sale_orders_status_check');
            DB::statement("ALTER TABLE sale_orders ADD CONSTRAINT sale_orders_status_check CHECK (status IN ('pending','shipped','delivered','cancelled'))");

            return;
        }

        Schema::table('sale_orders', function (Blueprint $table) use ($old) {
            $table->enum('status', $old)->default('pending')->change();
        });
    }
};
