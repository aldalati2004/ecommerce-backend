<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{

    public function run(): void
    {
        $user = User::firstOrCreate(
            ['email' => 'admin@gmail.com'],
            [
                'f_name' => 'Admin',
                'l_name' => 'Admin',
                'password' => Hash::make('11111111'),
            ]
        );
        $user->assignRole('admin');
    }
}
