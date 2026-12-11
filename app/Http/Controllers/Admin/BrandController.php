<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Brand\StoreBrandRequest;
use App\Http\Requests\Brand\UpdateBrandRequest;
use App\Models\Brand as ModelsBrand;
use OpenApi\Attributes as OA;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class BrandController extends Controller
{
    #[OA\Get(
        path: '/api/indexBrand',
        description: 'List brands',
        summary: 'List brands',
        security: [['Bearer' => []]],
        tags: ['Admin - Brands'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(ref: '#/components/parameters/page')]
    #[OA\Response(response: 200, description: 'Success', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedAdminBrandIndex'))]
    public function index()
    {
        $brand = QueryBuilder::for(ModelsBrand::query())
            ->allowedFilters(
                'name',
                'description',
                AllowedFilter::exact('is_active'),

                AllowedFilter::callback(
                    'search',
                    function ($query, $value) {
                        $query->where(function ($query) use ($value) {
                            $query->where('name', 'ILIKE', "%{$value}%")
                                ->orWhere('description', 'ILIKE', "%{$value}%");
                        });
                    }
                ),
            )
            ->allowedSorts('name', 'created_at')
            ->paginate(10)
            ->appends(request()->query());

        return response()->json($brand, 200);
    }

    #[OA\Get(
        path: '/api/showBrand/{id}',
        description: 'Get brand',
        summary: 'Get brand',
        security: [['Bearer' => []]],
        tags: ['Admin - Brands'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 1)]
    #[OA\Response(response: 200, description: 'Success', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedAdminBrandShow'))]
    #[OA\Response(response: 404, description: 'Not found')]
    public function show(int $id)
    {
        $brand = ModelsBrand::findOrFail($id);

        return response()->json($brand, 200);
    }

    #[OA\Post(
        path: '/api/storeBrand',
        description: 'Create brand',
        summary: 'Create brand',
        security: [['Bearer' => []]],
        tags: ['Admin - Brands'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\RequestBody(
        content: new OA\MediaType(
            mediaType: 'application/json',
            schema: new OA\Schema(
                required: ['name'],
                properties: [
                    new OA\Property(property: 'name', type: 'string', example: 'Nike'),
                    new OA\Property(property: 'description', type: 'string'),
                ]
            )
        )
    )]
    #[OA\Response(response: 201, description: 'Success', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedAdminBrandStore'))]
    #[OA\Response(response: 422, description: 'Validation error')]
    public function store(StoreBrandRequest $request)
    {
        $validated = $request->validated();
        $brand = ModelsBrand::create($validated);

        return response()->json(['message' => 'تم انشاء العلامة التجارية بنجاح', 'brand' => $brand], 201);
    }

    #[OA\Put(
        path: '/api/updateBrand/{id}',
        description: 'Update brand',
        summary: 'Update brand',
        security: [['Bearer' => []]],
        tags: ['Admin - Brands'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 1)]
    #[OA\RequestBody(
        content: new OA\MediaType(
            mediaType: 'application/json',
            schema: new OA\Schema(
                properties: [
                    new OA\Property(property: 'name', type: 'string'),
                    new OA\Property(property: 'description', type: 'string'),
                ]
            )
        )
    )]
    #[OA\Response(response: 200, description: 'Success', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedAdminBrandUpdate'))]
    #[OA\Response(response: 404, description: 'Not found')]
    #[OA\Response(response: 422, description: 'Validation error')]
    public function update(UpdateBrandRequest $request, int $id)
    {
        $brand = ModelsBrand::findOrFail($id);
        $validated = $request->validated();
        $brand->update($validated);

        return response()->json(
            [
                'message' => 'تم تحديث العلامة التجارية بنجاح',
                'brand' => $brand->fresh(),
            ],
            200
        );
    }

    #[OA\Delete(
        path: '/api/destroyBrand/{id}',
        description: 'Delete brand',
        summary: 'Delete brand',
        security: [['Bearer' => []]],
        tags: ['Admin - Brands'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 1)]
    #[OA\Response(response: 200, description: 'Deleted', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedMessage'))]
    #[OA\Response(response: 404, description: 'Not found')]
    public function destroy(int $id)
    {

        $brand = ModelsBrand::findOrFail($id);
        $brand->delete();

        return response()->json(['message' => 'Brand delete successfully '], 200);
    }
}
