<?php

namespace App\Models;

use App\Models\Concerns\BelongsToStore;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['currency_id', 'old_rate', 'new_rate', 'changed_by'])]
class ExchangeRateHistory extends Model
{
    use BelongsToStore;
    public function currency()
    {
        return $this->belongsTo(Currency::class);
    }

    public function changedBy()
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
