<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CartResources extends JsonResource
{

    public function toArray(Request $request): array
    {
        $user =  $this->user;
        return [
            'cart_id' => $this->id,

            'cartitems' => CartItemResources::collection(
                $this->whenLoaded('cartitems')
            ),
            'user' => $user ? [
                'id' => $user->id,
                'f_name' => $user->f_name,
                'l_name' => $user->l_name,
                'email' => $user->email
            ] : null,



        ];
    }
}
