<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('
            ALTER TABLE payments
            DROP CONSTRAINT payments_status_check
        ');

        DB::statement("
            ALTER TABLE payments
            ADD CONSTRAINT payments_status_check
            CHECK (
                status IN (
                    'pending',
                    'paid',
                    'failed',
                    'cancelled',
                    'refunded'
                )
            )
        ");
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('
            ALTER TABLE payments
            DROP CONSTRAINT payments_status_check
        ');

        DB::statement("
            ALTER TABLE payments
            ADD CONSTRAINT payments_status_check
            CHECK (
                status IN (
                    'pending',
                    'paid',
                    'authorized',
                    'failed',
                    'cancelled',
                    'expired'
                )
            )
        ");
    }
};
