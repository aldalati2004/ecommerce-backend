<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBranch;
use App\Models\Concerns\BelongsToStore;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['user_id'])]
class Cart extends Model
{
    use BelongsToStore;
    use BelongsToBranch;

    // Call inside the transaction, before reading any cart items or locking inventory.
    public static function lockForUser(User $user, bool $create = false): ?self
    {
        $cart = $user->cart()->lockForUpdate()->first();
        if ($cart === null && $create) {
            // The (branch_id, user_id) unique key arbitrates concurrent first adds.
            $cart = $user->cart()->firstOrCreate([]);
            $cart = $user->cart()->lockForUpdate()->findOrFail($cart->id);
        }

        return $cart;
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function cartitems()
    {
        return $this->hasMany(CartItems::class, 'cart_id');
    }
}
