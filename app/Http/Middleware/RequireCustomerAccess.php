<?php

namespace App\Http\Middleware;

use App\Support\BranchStaff;
use Closure;
use Illuminate\Http\Request;

class RequireCustomerAccess
{
    public function handle(Request $request, Closure $next)
    {
        abort_if($request->user('sanctum')?->hasAnyRole(BranchStaff::ROLES), 403);

        return $next($request);
    }
}
