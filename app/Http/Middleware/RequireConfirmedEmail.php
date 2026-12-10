<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class RequireConfirmedEmail
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->user('sanctum')?->needsEmailVerification()) {
            return response()->json([
                'message' => __('email_verification.required'),
                'code' => 'email_verification_required',
            ], 403);
        }

        return $next($request);
    }
}
