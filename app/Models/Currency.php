<?php

namespace App\Models;

use App\Models\Concerns\BelongsToStore;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['code', 'name', 'name_ar', 'symbol', 'decimal_places', 'rate', 'is_base', 'is_active'])]
class Currency extends Model
{
    use BelongsToStore;
    use SoftDeletes;

    protected function casts(): array
    {
        return [
            'rate' => 'decimal:8',
            'is_base' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function rateHistories()
    {
        return $this->hasMany(ExchangeRateHistory::class);
    }

    public function isBase(): bool
    {
        return (bool) $this->is_base;
    }
}
