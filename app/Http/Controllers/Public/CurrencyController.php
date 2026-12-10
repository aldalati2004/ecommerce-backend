<?php

namespace App\Http\Controllers\Public;

use App\Domain\Currency\Currency;
use App\Domain\Currency\CurrencyRepository;
use App\Domain\Payments\ShamCashCurrency;
use App\Http\Controllers\Controller;
use App\Http\Resources\Public\CurrencyResource;
use OpenApi\Attributes as OA;

class CurrencyController extends Controller
{
    #[OA\Get(
        path: '/api/currencies',
        description: 'List all active currencies with their exchange rates (units per 1 USD).',
        summary: 'List active currencies',
        tags: ['Currency'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Response(
        response: 200,
        description: 'Return all active currencies',
        content: new OA\MediaType(
            mediaType: 'application/json',
            schema: new OA\Schema(
                type: 'array',
                items: new OA\Items(ref: '#/components/schemas/Currency')
            )
        )
    )]
    public function index(CurrencyRepository $currencies)
    {
        return CurrencyResource::collection(collect($currencies->allActive()));
    }

    #[OA\Get(
        path: '/api/sham-cash/currencies',
        summary: 'List Sham Cash currencies',
        description: 'Use this list for the Sham Cash currency selector. Only active USD and SYP currencies are returned.',
        operationId: 'listShamCashCurrencies',
        tags: ['Sham-Cash'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Response(
        response: 200,
        description: 'Available Sham Cash currencies',
        content: new OA\JsonContent(properties: [
            new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/Currency')),
        ], type: 'object'),
    )]
    public function shamCash(CurrencyRepository $currencies)
    {
        $supported = collect($currencies->allActive())
            ->filter(fn (Currency $currency) => ShamCashCurrency::supports($currency->code))
            ->values();

        return CurrencyResource::collection($supported);
    }
}
