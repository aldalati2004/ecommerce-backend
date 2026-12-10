<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'slug'])]
class Store extends Model
{
    public const DEFAULT_SLUG = 'default';

    public function manager()
    {
        return $this->belongsTo(User::class);
    }

    public function members()
    {
        return $this->hasMany(User::class);
    }

    public function branches()
    {
        return $this->hasMany(StoreBranch::class);
    }

    public function currencies()
    {
        return $this->hasMany(Currency::class);
    }

    public function paymentMethods()
    {
        return $this->hasMany(PaymentMethod::class);
    }
}
