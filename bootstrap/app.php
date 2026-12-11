<?php

use App\Http\Middleware\NormalizeAuthorizationHeader;
use App\Http\Middleware\CheckAccountSessionVersion;
use App\Http\Middleware\ResolveCurrency;
use App\Http\Middleware\ResolveStore;
use App\Http\Middleware\RequireStoreAdmin;
use App\Http\Middleware\RequireCustomerAccess;
use App\Http\Middleware\RequireConfirmedEmail;
use App\Http\Middleware\SetLocale;
use App\Http\Middleware\StartDashboardApiSession;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
            'currency' => ResolveCurrency::class,
            'store.admin' => RequireStoreAdmin::class,
            'store.customer' => RequireCustomerAccess::class,
            'email.confirmed' => RequireConfirmedEmail::class,
        ]);
        $middleware->api(prepend: [NormalizeAuthorizationHeader::class, StartDashboardApiSession::class, ResolveStore::class, ResolveCurrency::class]);
        $middleware->web(append: [CheckAccountSessionVersion::class]);
        $middleware->prependToPriorityList(AuthenticatesRequests::class, CheckAccountSessionVersion::class);
        $middleware->append(SetLocale::class);
        $middleware->redirectGuestsTo(fn (Request $request) => match (true) {
            $request->is('panel', 'panel/*') => route('panel.login'),
            $request->is('shop', 'shop/*') => route('shop.login'),
            default => null,
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['code', 'phone_code', 'current_password']);
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
