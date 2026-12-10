<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class NormalizeAuthorizationHeader
{
    public function handle(Request $request, Closure $next)
    {
        $authorization = trim((string) $request->header('Authorization', ''));
        $authorization = trim($authorization, " \t\n\r\0\x0B\"'");

        if (preg_match('/^(?:bearer\s+)?["\']?(\d+\|[A-Za-z0-9]+)["\']?$/i', $authorization, $matches)) {
            $request->headers->set('Authorization', 'Bearer '.$matches[1]);
        }

        return $next($request);
    }
}
