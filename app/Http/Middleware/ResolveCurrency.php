<?php

namespace App\Http\Middleware;

use App\Domain\Currency\CurrencyRepository;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveCurrency
{
    public function __construct(
        private readonly CurrencyRepository $currencies,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $code = $request->header('X-Currency')
            ?? $request->query('currency');

        $currency = $this->currencies->resolve($code);

        $request->attributes->set('currency', $currency);
        $request->attributes->set('currency_code', $currency->code);
        app()->instance('currency', $currency);

        return $next($request);
    }
}
