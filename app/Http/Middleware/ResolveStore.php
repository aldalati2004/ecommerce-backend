<?php

namespace App\Http\Middleware;

use App\Models\Store;
use App\Models\StoreBranch;
use Closure;
use Illuminate\Http\Request;

class ResolveStore
{
    public function handle(Request $request, Closure $next)
    {
        $slug = $request->header('X-Store') ?? $request->query('store');
        abort_if($slug !== null && (! is_string($slug) || $slug === ''), 422, 'Select a valid store.');

        $user = $request->user('sanctum');
        $stores = Store::query();
        $store = $slug === null && $user?->store_id
            ? $stores->findOrFail($user->store_id)
            : $stores->where('slug', $slug ?? Store::DEFAULT_SLUG)->firstOrFail();

        abort_if($user?->store_id && (int) $user->store_id !== $store->id, 403, 'This account belongs to another store.');

        $branchSlug = $request->header('X-Branch') ?? $request->query('branch');
        abort_if($branchSlug !== null && (! is_string($branchSlug) || $branchSlug === ''), 422, 'Select a valid branch.');
        $branch = $branchSlug === null && $user?->branch_id
            ? $store->branches()->findOrFail($user->branch_id)
            : $store->branches()->where('slug', $branchSlug ?? StoreBranch::DEFAULT_SLUG)->firstOrFail();
        abort_if($user?->branch_id && (int) $user->branch_id !== $branch->id, 403, 'This account belongs to another branch.');

        $request->attributes->set(Store::class, $store);
        $request->attributes->set(StoreBranch::class, $branch);

        try {
            return $next($request);
        } finally {
            $request->attributes->remove(Store::class);
            $request->attributes->remove(StoreBranch::class);
        }
    }
}
