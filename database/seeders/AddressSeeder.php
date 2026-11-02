<?php

namespace Database\Seeders;

use App\Models\Address;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class AddressSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
         $addresses = [
            [
                'email' => 'ahmad@example.com',
                'address_line' => 'Alhamraa Al_Abeed Street',
                'city' => 'Damascus',
                'country' => 'Syria',
                'postal_code' => '12345',
            ],
            [
                'email' => 'mohammad@example.com',
                'address_line' => 'Baramkeh University Street',
                'city' => 'Damascus',
                'country' => 'Syria',
                'postal_code' => '12346',
            ],
            [
                'email' => 'omar@example.com',
                'address_line' => 'Doma Aljalaa Street',
                'city' => 'Ref Damascus',
                'country' => 'Syria',
                'postal_code' => '12347',
            ],
        ];

        foreach ($addresses as $data) {
            $user = User::where('email', $data['email'])->first();

            if (!$user) {
                continue;
            }

            Address::updateOrCreate(
                [
                    'user_id' => $user->id,
                    'address_line' => $data['address_line'],
                ],
                [
                    'city' => $data['city'],
                    'country' => $data['country'],
                    'postal_code' => $data['postal_code'],
                ]
            );
        }
        
    }
}
