<?php

namespace App\Models;

use App\Domain\Customers\CustomerEmail;
use App\Domain\Customers\CustomerPhone;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['f_name', 'l_name', 'email', 'phone', 'password'])]
#[Hidden(['password', 'remember_token', 'auth_version'])]
class User extends Authenticatable
{
    use HasApiTokens, HasFactory, HasRoles, Notifiable, SoftDeletes;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'email_verification_required' => 'boolean',
            'password' => 'hashed',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (User $user): void {
            if ($user->isDirty('phone') && CustomerPhone::normalize($user->getRawOriginal('phone')) !== $user->phone) {
                $user->phone_verified_at = null;
            }

            if ($user->isDirty('email') && CustomerEmail::normalize($user->getRawOriginal('email')) !== $user->email) {
                $user->email_verified_at = null;
                if ($user->hasRole('user')) {
                    $user->email_verification_required = true;
                }
            }
        });
    }

    protected function email(): Attribute
    {
        return Attribute::set(fn ($value) => CustomerEmail::normalize($value) ?? $value);
    }

    protected function phone(): Attribute
    {
        return Attribute::set(fn ($value) => CustomerPhone::normalize($value) ?? $value);
    }

    public function needsEmailVerification(): bool
    {
        return $this->email_verification_required && $this->email_verified_at === null;
    }

    public function address()
    {
        return $this->hasMany(Address::class);
    }

    public function store()
    {
        return $this->belongsTo(Store::class);
    }

    public function saleOrders()
    {
        return $this->hasMany(SaleOrders::class, 'user_id');
    }

    public function cart()
    {
        return $this->hasone(Cart::class, 'user_id');
    }
}
