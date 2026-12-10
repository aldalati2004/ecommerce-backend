<?php

namespace App\Console\Commands;

use App\Models\Store;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

class SetStoreOwner extends Command
{
    protected $signature = 'stores:set-owner {email : Email of the existing account that owns all stores}';

    protected $description = 'Assign the first super administrator for the store platform';

    public function handle(): int
    {
        return DB::transaction(function () {
            Store::where('slug', Store::DEFAULT_SLUG)->lockForUpdate()->firstOrFail();
            $owner = User::where('email', $this->argument('email'))->lockForUpdate()->first();

            if (! $owner || $owner->store_id) {
                $this->error('Choose an existing account that is not assigned to an individual store.');

                return self::FAILURE;
            }

            $role = Role::findOrCreate('super_admin', 'web');
            if (User::role($role, 'web')->whereKeyNot($owner->id)->exists()) {
                $this->error('A super administrator is already configured.');

                return self::FAILURE;
            }

            $owner->syncPermissions([]);
            $owner->syncRoles($role);
            $this->info('Super administrator assigned.');

            return self::SUCCESS;
        }, 3);
    }
}
