<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful;

class StartDashboardApiSession
{
    public function __construct(private EnsureFrontendRequestsAreStateful $stateful) {}

    public function handle(Request $request, Closure $next)
    {
        if ($request->header('X-Panel-Session') !== '1' || $request->bearerToken()
            || $request->is('api/login', 'api/reg', 'api/logout')) {
            return $next($request);
        }

        return $this->stateful->handle($request, $next);
    }
}
