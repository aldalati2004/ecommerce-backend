<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ShippingMethods\StoreShippingMethodsRequest;
use App\Http\Requests\ShippingMethods\UpdateShippingMethodsRequest;
use App\Models\ShippingMethods;
use OpenApi\Attributes as OA;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class ShippingMethodsController extends Controller
{
    #[OA\Get(
        path: '/api/getAllShippingMethodsByAdmin',
        description: 'List shipping methods',
        summary: 'List shipping methods',
        security: [['Bearer' => []]],
        tags: ['Admin - Shipping'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Response(response: 200, description: 'Success', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedAdminShippingMethodsIndex'))]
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
        path: '/api/getShippingMethodByAdmin/{id}',
        description: 'Get shipping method',
        summary: 'Get shipping method',
        security: [['Bearer' => []]],
        tags: ['Admin - Shipping'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 1)]
    #[OA\Response(response: 200, description: 'Success', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedAdminShippingMethodsShow'))]
    #[OA\Response(response: 404, description: 'Not found')]
    public function show(int $id)
    {
        $shipMethod = ShippingMethods::findOrFail($id);

        return response()->json($shipMethod, 200);
    }

    #[OA\Post(
        path: '/api/storeShippingMByAdmin',
        description: 'Create shipping method',
        summary: 'Create shipping method',
        security: [['Bearer' => []]],
        tags: ['Admin - Shipping'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\RequestBody(
        content: new OA\MediaType(
            mediaType: 'application/json',
            schema: new OA\Schema(
                required: ['name', 'cost', 'estimated_days'],
                properties: [
                    new OA\Property(property: 'name', type: 'string', example: 'Express'),
                    new OA\Property(property: 'cost', type: 'number', example: 5),
                    new OA\Property(property: 'estimated_days', type: 'integer', example: 2),
                ]
            )
        )
    )]
    #[OA\Response(response: 201, description: 'Success', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedMessage'))]
    #[OA\Response(response: 422, description: 'Validation error')]
    public function store(StoreShippingMethodsRequest $request)
    {

        $validated = $request->validated();
        ShippingMethods::create($validated);

        return response()->json(['message' => 'shipping method create successful'], 201);
    }

    #[OA\Put(
        path: '/api/updateSHMethByAdmin/{id}/admin',
        description: 'Update shipping method',
        summary: 'Update shipping method',
        security: [['Bearer' => []]],
        tags: ['Admin - Shipping'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 1)]
    #[OA\RequestBody(
        content: new OA\MediaType(
            mediaType: 'application/json',
            schema: new OA\Schema(type: 'object')
        )
    )]
    #[OA\Response(response: 201, description: 'Success', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedMessage'))]
    #[OA\Response(response: 404, description: 'Not found')]
    #[OA\Response(response: 422, description: 'Validation error')]
    public function update(UpdateShippingMethodsRequest $request, int $id)
    {
        $shipMethod = ShippingMethods::findOrFail($id);
        $validated = $request->validated();
        $shipMethod->update($validated);

        return response()->json(['message' => 'shipping method update successful'], 201);
    }

    #[OA\Delete(
        path: '/api/delShMethByAdmin/{id}/admin',
        description: 'Delete shipping method',
        summary: 'Delete shipping method',
        security: [['Bearer' => []]],
        tags: ['Admin - Shipping'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 1)]
    #[OA\Response(response: 201, description: 'Deleted', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedMessage'))]
    #[OA\Response(response: 404, description: 'Not found')]
    public function destroy(int $id)
    {
        $shipMethod = ShippingMethods::findOrFail($id);
        $shipMethod->delete();

        return response()->json(['message' => 'shipping method delete successful'], 201);
    }
}
