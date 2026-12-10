<?php

namespace App\Models\Concerns;

use App\Models\StoreBranch;
use App\Support\StoreContext;
use Illuminate\Database\Eloquent\Builder;

trait BelongsToBranch
{
    protected static function bootBelongsToBranch(): void
    {
        static::addGlobalScope('branch', function (Builder $query): void {
            if ($branch = StoreContext::branch()) {
                $query->where($query->qualifyColumn('branch_id'), $branch->id);
            }
        });

        static::creating(function ($model): void {
            $model->branch_id ??= StoreContext::branch()?->id
                ?? StoreBranch::where('store_id', $model->store_id ?? StoreContext::id())
                    ->where('slug', StoreBranch::DEFAULT_SLUG)->firstOrFail()->id;
        });
    }

    public function branch()
    {
        return $this->belongsTo(StoreBranch::class, 'branch_id');
    }
}
