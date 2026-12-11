<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\ShippingMethods;
use OpenApi\Attributes as OA;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class ShippingMethodsController extends Controller
{
    #[OA\Get(
        path: '/api/shippingmethodpublic',
        description: 'List shipping methods',
        summary: 'List shipping methods',
        tags: ['Public - Shipping'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(ref: '#/components/parameters/page')]
    #[OA\Response(response: 200, description: 'Success', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedPublicShippingMethodsIndex'))]
    public function index()
    {
        $shipMethod = QueryBuilder::for(ShippingMethods::query())
            ->allowedFilters(
                AllowedFilter::callback('search', function ($query, $value) {
                    $query->where('name', 'ILIKE', "%{$value}%");
                }),
                AllowedFilter::exact('cost'),
                AllowedFilter::exact('estimated_days'),
            )
            ->allowedSorts(
                'name',
                'cost',
                'estimated_days',
                'created_at',
                'updated_at'
            )
            ->defaultSort('-created_at')
            ->paginate(10)
            ->appends(request()->query());

        return response()->json($shipMethod, 200);
    }

    #[OA\Get(
        path: '/api/shippingmethodpublic/{id}',
        description: 'Get shipping method',
        summary: 'Get shipping method',
        tags: ['Public - Shipping'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 1)]
    #[OA\Response(response: 200, description: 'Success', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedPublicShippingMethodsShow'))]
    #[OA\Response(response: 404, description: 'Not found')]
    public function show(int $id)
    {
        $shipMethod = ShippingMethods::findOrFail($id);

        return response()->json($shipMethod, 200);
    }
}
