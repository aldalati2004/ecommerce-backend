<?php

namespace App\Http\Middleware;

use App\Domain\Customers\RevokeAuthentication;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

final class CheckAccountSessionVersion
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->hasSession()) {
            $guard = Auth::guard('web');
            $user = $guard->user();
            $session = $request->session();
            if ($user && (int) $session->get(RevokeAuthentication::SESSION_VERSION, 0) !== (int) $user->auth_version) {
                $guard->logoutCurrentDevice();
                $session->invalidate();
                $session->regenerateToken();
            }
        }

        return $next($request);
    }
}
