<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const STORE_TABLES = [
        'brands', 'categories', 'products', 'product_variants', 'product_images',
        'specifications', 'variant_specifications', 'inventories', 'carts', 'cart_items',
        'shipping_methods', 'payment_methods', 'sale_orders', 'sale_order_items',
        'payments', 'invoices', 'sham_cash_reviews', 'currencies', 'exchange_rate_histories',
    ];

    private const STORE_UNIQUE_COLUMNS = [
        'brands' => ['name'],
        'categories' => ['name'],
        'product_variants' => ['sku'],
        'carts' => ['user_id'],
        'shipping_methods' => ['name'],
        'payment_methods' => ['name', 'code'],
        'currencies' => ['code'],
    ];

    public function up(): void
    {
        Schema::create('stores', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->foreignId('manager_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        $defaultId = DB::table('stores')->insertGetId([
            'name' => 'Main Store',
            'slug' => 'default',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('store_id')->nullable()->constrained()->restrictOnDelete();
            $table->index('store_id');
        });

        $this->dropSpecificationIndexes();

        foreach (self::STORE_TABLES as $name) {
            Schema::table($name, function (Blueprint $table) use ($defaultId) {
                $table->foreignId('store_id')->default($defaultId)->constrained()->restrictOnDelete();
                $table->index('store_id');
            });
        }

        foreach (self::STORE_UNIQUE_COLUMNS as $name => $columns) {
            Schema::table($name, function (Blueprint $table) use ($columns) {
                foreach ($columns as $column) {
                    $table->dropUnique([$column]);
                    $table->unique(['store_id', $column]);
                }
            });
        }

        $this->createSpecificationIndexes('store_id, LOWER(name)');
    }

    public function down(): void
    {
        if (DB::table('stores')->where('slug', '<>', 'default')->exists()) {
            throw new LogicException('Store isolation cannot be rolled back while additional stores exist.');
        }

        $this->dropSpecificationIndexes();

        foreach (self::STORE_UNIQUE_COLUMNS as $name => $columns) {
            Schema::table($name, function (Blueprint $table) use ($columns) {
                foreach ($columns as $column) {
                    $table->dropUnique(['store_id', $column]);
                    $table->unique([$column]);
                }
            });
        }

        foreach ([...self::STORE_TABLES, 'users'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropIndex(['store_id']);
                $table->dropConstrainedForeignId('store_id');
            });
        }

        $this->createSpecificationIndexes('LOWER(name)');
        Schema::dropIfExists('stores');
    }

    private function dropSpecificationIndexes(): void
    {
        DB::statement('DROP INDEX specifications_name_unique_active');
        DB::statement('DROP INDEX variant_specifications_unique_active');
    }

    private function createSpecificationIndexes(string $nameColumns): void
    {
        DB::statement("CREATE UNIQUE INDEX specifications_name_unique_active ON specifications ({$nameColumns}) WHERE deleted_at IS NULL");
        DB::statement('CREATE UNIQUE INDEX variant_specifications_unique_active ON variant_specifications (product_variant_id, specification_id) WHERE deleted_at IS NULL');
    }
};
