<?php

namespace App\Providers;

use App\Domain\Currency\CurrencyRepository;
use App\Domain\Customers\CustomerPhone;
use App\Models\Currency;
use App\Models\User;
use App\Observers\CurrencyObserver;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(CurrencyRepository::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Currency::observe(CurrencyObserver::class);
        Gate::before(fn (User $user) => $user->hasRole('super_admin') ? true : null);

        $emailKey = static fn (Request $request) => hash('sha256', is_string($request->input('email'))
            ? strtolower(trim($request->input('email'))) : '');
        RateLimiter::for('customer-password-request', fn (Request $request) => [
            Limit::perMinute(120)->by('ip:'.$request->ip()),
            Limit::perHour(6)->by('email:'.$emailKey($request)),
        ]);
        RateLimiter::for('customer-password-update', fn (Request $request) => [
            Limit::perMinute(120)->by('ip:'.$request->ip()),
            Limit::perHour(30)->by('email:'.$emailKey($request)),
        ]);
        RateLimiter::for('customer-phone-request', fn (Request $request) => [
            Limit::perMinute(40)->by('ip:'.$request->ip()),
            Limit::perHour(6)->by('phone:'.hash('sha256', CustomerPhone::normalize($request->input('phone')) ?? '')),
            Limit::perHour(6)->by('email:'.$emailKey($request)),
        ]);
    }
}
