<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'slug'])]
class StoreBranch extends Model
{
    public const DEFAULT_SLUG = 'main';
}
