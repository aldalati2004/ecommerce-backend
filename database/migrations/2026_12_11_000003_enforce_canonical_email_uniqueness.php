<?php

use App\Domain\Customers\AccountIdentity;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('LOCK TABLE users IN SHARE MODE');
        }

        $expression = AccountIdentity::emailExpression();
        $duplicates = DB::table('users')->selectRaw($expression.' AS normalized_email')
            ->groupByRaw($expression)->havingRaw('count(*) > 1');
        $ids = DB::table('users')->whereIn(DB::raw($expression), $duplicates)->orderBy('id')->pluck('id');
        if ($ids->isNotEmpty()) {
            throw new RuntimeException('Cannot enforce canonical email uniqueness. Conflicting user IDs: '.$ids->implode(', '));
        }

        DB::statement('CREATE UNIQUE INDEX users_email_normalized_unique ON users ('.$expression.')');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX users_email_normalized_unique');
    }
};
