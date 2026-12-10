<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class ProtectApiDocumentation
{
    public function handle(Request $request, Closure $next): Response
    {
        $local = app()->environment('local', 'testing');
        if (! $local) {
            abort_unless(config('l5-swagger.defaults.protected_access'), 404);
            $user = $request->user('web');
            abort_unless($user, 401);
            abort_unless($user->hasRole('super_admin', 'web') && ! $user->needsEmailVerification(), 403);
        }

        if ($request->routeIs('l5-swagger.*.docs')) {
            $paths = $request->offsetGet('config')['paths'];
            $file = $request->route('jsonFile') ?? $paths['docs_json'];
            abort_unless(in_array($file, array_filter([$paths['docs_json'], $paths['docs_yaml'] ?? null]), true), 404);
            // The package reads this filename from request data, which can otherwise override the route parameter.
            $request->offsetSet('jsonFile', $file);
            if (! $local) {
                abort_unless(is_readable($paths['docs'].'/'.$file), 404);
            }
        }

        $response = $next($request);
        $response->headers->set('Cache-Control', 'private, no-store');
        $response->headers->remove('Expires');

        return $response;
    }
}
