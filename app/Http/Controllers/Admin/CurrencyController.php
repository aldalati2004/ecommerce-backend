<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Currency\StoreCurrencyRequest;
use App\Http\Requests\Admin\Currency\UpdateCurrencyRequest;
use App\Http\Resources\Admin\CurrencyResource;
use App\Models\Currency;
use OpenApi\Attributes as OA;

class CurrencyController extends Controller
{
    #[OA\Get(
        path: '/api/Admincurrencies',
        description: 'List all currencies (including inactive) with their exchange rates.',
        summary: 'List currencies',
        operationId: 'listAdminCurrencies',
        security: [['Bearer' => []]],
        tags: ['Admin - Currency'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Response(response: 200, description: 'Return paginated currencies', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedAdminCurrencyIndex'))]
    public function index()
    {
        $currencies = Currency::orderByDesc('is_base')->orderBy('code')->paginate(25);

        return CurrencyResource::collection($currencies);
    }

    #[OA\Post(
        path: '/api/Admincurrencies',
        description: 'Create a new currency. Rate = units of this currency per 1 USD.',
        summary: 'Create currency',
        security: [['Bearer' => []]],
        tags: ['Admin - Currency'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\RequestBody(
        content: new OA\MediaType(
            mediaType: 'application/json',
            schema: new OA\Schema(
                required: ['code', 'name', 'rate'],
                properties: [
                    new OA\Property(property: 'code', type: 'string', example: 'GBP'),
                    new OA\Property(property: 'name', type: 'string', example: 'British Pound'),
                    new OA\Property(property: 'name_ar', type: 'string', example: 'جنيه إسترليني', nullable: true),
                    new OA\Property(property: 'symbol', type: 'string', example: '£', nullable: true),
                    new OA\Property(property: 'decimal_places', type: 'integer', example: 2, nullable: true),
                    new OA\Property(property: 'rate', type: 'number', format: 'float', example: 0.8),
                    new OA\Property(property: 'is_active', type: 'boolean', example: true, nullable: true),
                ]
            )
        )
    )]
    #[OA\Response(response: 201, description: 'Currency created successfully', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedAdminCurrencyStore'))]
    #[OA\Response(response: 422, description: 'Validation error')]
    public function store(StoreCurrencyRequest $request)
    {
        $validated = $request->validated();
        $validated['code'] = strtoupper($validated['code']);
        $validated['is_base'] = false;

        $currency = Currency::create($validated);

        return response()->json([
            'message' => 'Currency created successfully',
            'currency' => new CurrencyResource($currency),
        ], 201);
    }

    #[OA\Get(
        path: '/api/Admincurrencies/{id}',
        description: 'Show a single currency.',
        summary: 'Show currency',
        security: [['Bearer' => []]],
        tags: ['Admin - Currency'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 1)]
    #[OA\Response(response: 200, description: 'Return currency', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedAdminCurrencyShow'))]
    #[OA\Response(response: 404, description: 'Currency not found')]
    public function show(int $id)
    {
        return new CurrencyResource(Currency::findOrFail($id));
    }

    #[OA\Put(
        path: '/api/Admincurrencies/{id}',
        description: 'Update a currency. For SYP, send the number of Syrian pounds per 1 USD in rate. Only new checkouts use the updated rate. The rate change is recorded in history.',
        summary: 'Update currency',
        operationId: 'updateCurrency',
        security: [['Bearer' => []]],
        tags: ['Admin - Currency'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 1)]
    #[OA\RequestBody(
        content: new OA\MediaType(
            mediaType: 'application/json',
            schema: new OA\Schema(
                properties: [
                    new OA\Property(property: 'code', type: 'string', example: 'GBP'),
                    new OA\Property(property: 'name', type: 'string', example: 'British Pound'),
                    new OA\Property(property: 'name_ar', type: 'string', nullable: true),
                    new OA\Property(property: 'symbol', type: 'string', nullable: true),
                    new OA\Property(property: 'decimal_places', type: 'integer', nullable: true),
                    new OA\Property(property: 'rate', type: 'number', format: 'float', example: 0.81),
                    new OA\Property(property: 'is_active', type: 'boolean', nullable: true),
                ]
            ),
            example: ['rate' => 13000],
        )
    )]
    #[OA\Response(response: 200, description: 'Currency updated successfully', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedAdminCurrencyUpdate'))]
    #[OA\Response(response: 404, description: 'Currency not found')]
    #[OA\Response(response: 422, description: 'Validation error')]
    public function update(UpdateCurrencyRequest $request, int $id)
    {
        $currency = Currency::findOrFail($id);
        $validated = $request->validated();

        if (isset($validated['code'])) {
            $validated['code'] = strtoupper($validated['code']);
        }

        $currency->update($validated);

        return response()->json([
            'message' => 'Currency updated successfully',
            'currency' => new CurrencyResource($currency->fresh()),
        ], 200);
    }

    #[OA\Delete(
        path: '/api/Admincurrencies/{id}',
        description: 'Delete a currency. The base currency (USD) cannot be deleted.',
        summary: 'Delete currency',
        security: [['Bearer' => []]],
        tags: ['Admin - Currency'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 1)]
    #[OA\Response(response: 200, description: 'Currency deleted successfully', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedMessage'))]
    #[OA\Response(response: 404, description: 'Currency not found')]
    #[OA\Response(response: 422, description: 'Base currency cannot be deleted')]
    public function destroy(int $id)
    {
        $currency = Currency::findOrFail($id);

        if ($currency->is_base) {
            return response()->json([
                'message' => 'The base currency cannot be deleted',
            ], 422);
        }

        $currency->delete();

        return response()->json(['message' => 'Currency deleted successfully'], 200);
    }

    #[OA\Get(
        path: '/api/Admincurrencies/{id}/history',
        description: 'Exchange rate change history for a currency.',
        summary: 'Currency rate history',
        security: [['Bearer' => []]],
        tags: ['Admin - Currency'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 1)]
    #[OA\Response(response: 200, description: 'Return paginated rate history', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedAdminCurrencyHistory'))]
    public function history(int $id)
    {
        $currency = Currency::findOrFail($id);
        $histories = $currency->rateHistories()
            ->with('changedBy:id,f_name,l_name,email')
            ->latest()
            ->paginate(25);

        return response()->json($histories, 200);
    }
}
