<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const BRANCH_TABLES = ['carts', 'inventories', 'sale_orders', 'payments', 'invoices'];

    public function up(): void
    {
        Schema::create('store_branches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->string('slug', 64);
            $table->timestamps();
            $table->unique(['store_id', 'slug']);
        });

        $branches = [];
        foreach (DB::table('stores')->orderBy('id')->pluck('id') as $storeId) {
            $branches[$storeId] = DB::table('store_branches')->insertGetId([
                'store_id' => $storeId, 'name' => 'Main Branch', 'slug' => 'main',
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        Schema::table('users', fn (Blueprint $table) => $table->foreignId('branch_id')->nullable()->constrained('store_branches')->restrictOnDelete());
        foreach (self::BRANCH_TABLES as $name) {
            Schema::table($name, function (Blueprint $table) use ($branches) {
                $table->foreignId('branch_id')->default($branches[1])->constrained('store_branches')->restrictOnDelete();
                $table->index('branch_id');
            });
            foreach ($branches as $storeId => $branchId) {
                DB::table($name)->where('store_id', $storeId)->update(['branch_id' => $branchId]);
            }
        }

        Schema::table('carts', function (Blueprint $table) {
            $table->dropUnique(['store_id', 'user_id']);
            $table->unique(['branch_id', 'user_id']);
        });
        Schema::table('inventories', function (Blueprint $table) {
            $table->dropUnique(['product_variant_id']);
            $table->unique(['branch_id', 'product_variant_id']);
        });
        Schema::table('payments', fn (Blueprint $table) => $table->foreignId('collected_by')->nullable()->constrained('users')->nullOnDelete());
        DB::table('payment_methods')->whereNull('code')->where('name', 'cash')->update(['code' => 'cash']);

        $role = Spatie\Permission\Models\Role::findOrCreate('store_staff', 'web');
        $permissions = array_map(
            fn (string $permission) => Spatie\Permission\Models\Permission::findOrCreate($permission, 'web'),
            App\Support\CashierAccess::PERMISSIONS,
        );
        $role->syncPermissions($permissions);
        $staff = DB::table('model_has_roles')->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->where('roles.name', 'store_staff')->where('model_has_roles.model_type', App\Models\User::class)
            ->pluck('model_has_roles.model_id');
        DB::table('model_has_permissions')->where('model_type', App\Models\User::class)
            ->whereIn('model_id', $staff)->delete();
        foreach ($branches as $storeId => $branchId) {
            DB::table('users')->whereIn('id', $staff)->where('store_id', $storeId)->update(['branch_id' => $branchId]);
        }
    }

    public function down(): void
    {
        if (DB::table('store_branches')->where('slug', '<>', 'main')->exists()) {
            throw new LogicException('Branch isolation cannot be rolled back while additional branches exist.');
        }

        Schema::table('payments', fn (Blueprint $table) => $table->dropConstrainedForeignId('collected_by'));
        Schema::table('carts', function (Blueprint $table) {
            $table->dropUnique(['branch_id', 'user_id']);
            $table->unique(['store_id', 'user_id']);
        });
        Schema::table('inventories', function (Blueprint $table) {
            $table->dropUnique(['branch_id', 'product_variant_id']);
            $table->unique('product_variant_id');
        });
        foreach (self::BRANCH_TABLES as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropIndex(['branch_id']);
                $table->dropConstrainedForeignId('branch_id');
            });
        }
        Schema::table('users', fn (Blueprint $table) => $table->dropConstrainedForeignId('branch_id'));
        Schema::dropIfExists('store_branches');
    }
};
