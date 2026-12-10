<?php

use App\Support\BranchStaff;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    public function up(): void
    {
        BranchStaff::syncPermissions();
    }

    public function down(): void
    {
        Role::where('guard_name', 'web')
            ->whereIn('name', [BranchStaff::MANAGER, BranchStaff::ACCOUNTANT])
            ->get()->each->delete();
    }
};
