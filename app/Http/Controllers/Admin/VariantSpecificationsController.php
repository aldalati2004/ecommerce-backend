<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\VariantSpecifications\StoreVariantSpecificationRequest;
use App\Http\Requests\VariantSpecifications\UpdateVariantSpecificationRequest;
use App\Models\VariantSpecifications;
use OpenApi\Attributes as OA;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class VariantSpecificationsController extends Controller
{
    #[OA\Get(
        path: '/api/Adminvariantspecification',
        description: 'List variant specifications',
        summary: 'List variant specifications',
        security: [['Bearer' => []]],
        tags: ['Admin - Specifications'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(ref: '#/components/parameters/page')]
    #[OA\Response(response: 200, description: 'Success', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedAdminVariantSpecificationsIndex'))]
    public function index()
    {
        $variant = QueryBuilder::for(VariantSpecifications::query())
            ->allowedFilters(
                AllowedFilter::exact('product_variant_id'),
                AllowedFilter::exact('specification_id'),
                AllowedFilter::exact('value'),

                AllowedFilter::callback('search', function ($qyrey, $value) {
                    $qyrey->where(function ($query) use ($value) {
                        $query->where('value', 'ILIKE', "%{$value}%");
                    });
                }),
            )->allowedSorts(
                'product_variant_id',
                'specification_id',
                'value',
                'created_at',
            )->with('specification')
            ->paginate(10)
            ->appends(request()->query());

        return response()->json($variant, 200);
    }

    #[OA\Get(
        path: '/api/Adminvariantspecification/{id}',
        description: 'Get variant specification',
        summary: 'Get variant specification',
        security: [['Bearer' => []]],
        tags: ['Admin - Specifications'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 1)]
    #[OA\Response(response: 200, description: 'Success', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedAdminVariantSpecificationsShow'))]
    #[OA\Response(response: 404, description: 'Not found')]
    public function show(int $id)
    {
        $variant = VariantSpecifications::findOrFail($id);

        return response()->json($variant, 200);
    }

    #[OA\Post(
        path: '/api/Adminvariantspecification',
        description: 'Create variant specification',
        summary: 'Create variant specification',
        security: [['Bearer' => []]],
        tags: ['Admin - Specifications'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\RequestBody(
        content: new OA\MediaType(
            mediaType: 'application/json',
            schema: new OA\Schema(type: 'object')
        )
    )]
    #[OA\Response(response: 201, description: 'Success', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedAdminVariantSpecificationsStore'))]
    #[OA\Response(response: 422, description: 'Validation error')]
    public function store(StoreVariantSpecificationRequest $request)
    {
        $validated = $request->validated();
        $variant = VariantSpecifications::create($validated);

        return response()->json([
            'message' => 'Variant Specifications create successfully',
            'Variant Specifications' => $variant,
        ], 201);
    }

    #[OA\Put(
        path: '/api/Adminvariantspecification/{id}',
        description: 'Update variant specification',
        summary: 'Update variant specification',
        security: [['Bearer' => []]],
        tags: ['Admin - Specifications'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 1)]
    #[OA\RequestBody(
        content: new OA\MediaType(
            mediaType: 'application/json',
            schema: new OA\Schema(type: 'object')
        )
    )]
    #[OA\Response(response: 200, description: 'Success', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedAdminVariantSpecificationsUpdate'))]
    #[OA\Response(response: 404, description: 'Not found')]
    #[OA\Response(response: 422, description: 'Validation error')]
    public function update(UpdateVariantSpecificationRequest $request, int $id)
    {
        $variant = VariantSpecifications::findOrFail($id);
        $validated = $request->validated();
        $variant->update($validated);

        return response()->json(
            [
                'message' => 'Variant Specifications update successfully',
                'Variant Specifications' => $variant->fresh(),
            ],
            200
        );
    }

    #[OA\Delete(
        path: '/api/Adminvariantspecification/{id}',
        description: 'Delete variant specification',
        summary: 'Delete variant specification',
        security: [['Bearer' => []]],
        tags: ['Admin - Specifications'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 1)]
    #[OA\Response(response: 200, description: 'Deleted', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedMessage'))]
    #[OA\Response(response: 404, description: 'Not found')]
    public function destroy(int $id)
    {

        $variant = VariantSpecifications::findOrFail($id);
        $variant->delete();

        return response()->json(['message' => 'Variant Specifications delete successfully '], 200);
    }
}
