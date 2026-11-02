<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['user_id'])]
class Cart extends Model
{
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
    public function cartitems()
    {
        return $this->hasMany(CartItems::class, 'cart_id');
    }
}
