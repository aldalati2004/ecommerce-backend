<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AdressResource extends JsonResource
{

    public function toArray(Request $request): array
    {
        return [
            'user' => $this->whenLoaded('user', function ($user) {
                return [
                    'full name' => $user->f_name . ' ' . $user->l_name,
                    'email' => $user->email,
                    'phone number ' => $user->phone,

                ];
            }),

            'address_line' => $this->address_line,
            'city' => $this->city,
            'country' => $this->country,
            'postal_code' => $this->postal_code
        ];
    }
}
