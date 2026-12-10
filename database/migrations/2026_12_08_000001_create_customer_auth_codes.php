<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_auth_codes', function (Blueprint $table) {
            $table->string('id', 64)->primary();
            $table->string('digest', 64);
            $table->timestamp('sent_at');
            $table->timestamp('expires_at')->index();
            $table->unsignedSmallInteger('attempts')->default(0);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('phone_verified_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('phone_verified_at');
        });
        Schema::dropIfExists('customer_auth_codes');
    }
};
