<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    
    public function up(): void
    {
        Schema::create('specifications', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->softDeletes();
            $table->timestamps();
        });

        DB::statement("
        CREATE UNIQUE INDEX specifications_name_unique_active
        ON specifications (LOWER(name))
        WHERE deleted_at IS NULL
    ");
    }

    
    public function down(): void
    {
        Schema::dropIfExists('specifications');
    }
};
