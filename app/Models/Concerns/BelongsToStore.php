<?php

namespace App\Models\Concerns;

use App\Models\Store;
use App\Support\StoreContext;
use Illuminate\Database\Eloquent\Builder;

trait BelongsToStore
{
    protected static function bootBelongsToStore(): void
    {
        static::addGlobalScope('store', function (Builder $query): void {
            if ($store = StoreContext::current()) {
                $query->where($query->qualifyColumn('store_id'), $store->id);
            }
        });

        static::creating(function ($model): void {
            $model->store_id ??= StoreContext::id();
        });
    }

    public function store()
    {
        return $this->belongsTo(Store::class);
    }
}
