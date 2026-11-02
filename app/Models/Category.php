<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'description','is_active'])]

class Category extends Model
{
     use HasFactory, Notifiable, SoftDeletes;
    public function products()
    {
        return $this->hasMany(Product::class);
    }
}
