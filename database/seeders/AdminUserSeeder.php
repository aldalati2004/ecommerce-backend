<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Support\Str;

class AdminUserSeeder extends DemoSeeder
{
    protected function seedDemo(): void
    {
        $user = User::firstOrCreate(
            ['email' => 'admin@gmail.com'],
            [
                'f_name' => 'Admin',
                'l_name' => 'Admin',
                'password' => Str::password(24),
            ]
        );
        if ($user->wasRecentlyCreated) {
            $user->assignRole('admin');
        }
    }
}
