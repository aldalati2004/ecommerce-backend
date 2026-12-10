<?php

namespace App\Http\Middleware;

use App\Models\Store;
use App\Support\BranchStaff;
use App\Support\StoreContext;
use Closure;
use Illuminate\Http\Request;

class RequireStoreAdmin
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if ($user->hasAnyRole(BranchStaff::ROLES) && ! $user->hasRole('super_admin')) {
            $role = BranchStaff::roleOf($user);
            abort_unless($role && (int) $user->store_id === StoreContext::id()
                && (int) $user->branch_id === StoreContext::branch()?->id
                && in_array($request->route()?->getName(), BranchStaff::ROUTES[$role], true), 403);

            return $next($request);
        }

        abort_unless($user->hasRole('super_admin')
            || ($user->hasRole('admin') && (int) $user->store_id === StoreContext::id()
                && $user->id === (int) StoreContext::current()?->manager_id)
            || ($user->store_id === null
                && StoreContext::current()?->slug === Store::DEFAULT_SLUG
                && StoreContext::current()?->manager_id === null), 403);

        return $next($request);
    }
}
