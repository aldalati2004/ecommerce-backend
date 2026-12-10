<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends DemoSeeder
{
    /**
     * Run the database seeds.
     */
    protected function seedDemo(): void
    {
        $users = [
            [
                'f_name' => 'Ahmad',
                'l_name' => 'Ali',
                'email' => 'ahmad@example.com',
                'password' => '11111111',
            ],
            [
                'f_name' => 'Mohammad',
                'l_name' => 'Khaled',
                'email' => 'mohammad@example.com',
                'password' => '11111111',
            ],
            [
                'f_name' => 'Omar',
                'l_name' => 'Hassan',
                'email' => 'omar@example.com',
                'password' => '11111111',
            ],
        ];

        foreach ($users as $data) {
            $user = User::firstOrCreate(
                ['email' => $data['email']],
                [
                    'f_name' => $data['f_name'],
                    'l_name' => $data['l_name'],
                    'password' => Hash::make($data['password']),
                ]
            );

            if ($user->wasRecentlyCreated) {
                $user->assignRole('user');
            }
        }
    }
}
