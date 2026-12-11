<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Variant\StoreVariantRequest;
use App\Http\Requests\Variant\UpdateVariantRequest;
use App\Http\Resources\Public\ProductVariantResource;
use App\Models\productVariant;
use OpenApi\Attributes as OA;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class productVariantsController extends Controller
{
    #[OA\Get(
        path: '/api/showVariant',
        description: 'List product variants',
        summary: 'List product variants',
        security: [['Bearer' => []]],
        tags: ['Admin - Product Variants'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(ref: '#/components/parameters/page')]
    #[OA\Response(response: 200, description: 'Success', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedAdminProductVariantsIndex'))]
    public function index()
    {
        $variant = QueryBuilder::for(productVariant::query())
            ->allowedFilters(
                AllowedFilter::exact('product_id'),
                AllowedFilter::exact('price'),

                AllowedFilter::callback('search', function ($query, $value) {
                    $query->where(function ($query) use ($value) {
                        $query->where('sku', 'ILIKE', "%{$value}%")
                            ->orWhereHas('product', function ($productQuery) use ($value) {
                                $productQuery->where('name', 'ILIKE', "%{$value}%");
                            });
                    });
                }),
                AllowedFilter::callback('price_min', function ($query, $value) {
                    $query->where('price', '>=', $value);
                }),
                AllowedFilter::callback('price_max', function ($query, $value) {
                    $query->where('price', '<=', $value);
                }),

            )->allowedSorts('id', 'product_id', 'price')
            ->with('product')
            ->paginate(25)->appends(request()->query());

        return ProductVariantResource::collection($variant);
    }

    #[OA\Get(
        path: '/api/showVariant/{id}',
        description: 'Get product variant',
        summary: 'Get product variant',
        security: [['Bearer' => []]],
        tags: ['Admin - Product Variants'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 1)]
    #[OA\Response(response: 200, description: 'Success', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedAdminProductVariantsShow'))]
    #[OA\Response(response: 404, description: 'Not found')]
    public function show(int $id)
    {
        $variant = productVariant::with('product')
            ->findOrFail($id);

        return response()->json($variant, 200);
    }

    #[OA\Post(
        path: '/api/storevariant',
        description: 'Create product variant',
        summary: 'Create product variant',
        security: [['Bearer' => []]],
        tags: ['Admin - Product Variants'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\RequestBody(
        content: new OA\MediaType(
            mediaType: 'application/json',
            schema: new OA\Schema(
                required: ['product_id', 'sku', 'price'],
                properties: [
                    new OA\Property(property: 'product_id', type: 'integer', example: 1),
                    new OA\Property(property: 'sku', type: 'string', example: 'SKU-001'),
                    new OA\Property(property: 'price', type: 'number', example: 19.99),
                ]
            )
        )
    )]
    #[OA\Response(response: 200, description: 'Success', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedAdminProductVariantsStore'))]
    #[OA\Response(response: 422, description: 'Validation error')]
    public function store(StoreVariantRequest $request)
    {
        $validated = $request->validated();
        $variant = productVariant::create($validated);
        $variant->load(['product']);

        return response()->json(['message' => 'create variant successfully', 'variant' => $variant], 200);
    }

    #[OA\Put(
        path: '/api/updateVariant/{id}',
        description: 'Update product variant',
        summary: 'Update product variant',
        security: [['Bearer' => []]],
        tags: ['Admin - Product Variants'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 1)]
    #[OA\RequestBody(
        content: new OA\MediaType(
            mediaType: 'application/json',
            schema: new OA\Schema(
                properties: [
                    new OA\Property(property: 'product_id', type: 'integer'),
                    new OA\Property(property: 'sku', type: 'string'),
                    new OA\Property(property: 'price', type: 'number'),
                ]
            )
        )
    )]
    #[OA\Response(response: 200, description: 'Success', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedAdminProductVariantsUpdate'))]
    #[OA\Response(response: 404, description: 'Not found')]
    #[OA\Response(response: 422, description: 'Validation error')]
    public function update(UpdateVariantRequest $request, int $id)
    {
        $variant = productVariant::findOrFail($id);
        $validated = $request->validated();
        $variant->update($validated);
        $variant->load('product');

        return response()->json(['message' => 'update variant successfully', 'variant' => $variant], 200);
    }

    #[OA\Delete(
        path: '/api/deletevariant/{id}',
        description: 'Delete product variant',
        summary: 'Delete product variant',
        security: [['Bearer' => []]],
        tags: ['Admin - Product Variants'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 1)]
    #[OA\Response(response: 201, description: 'Deleted', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedMessage'))]
    #[OA\Response(response: 404, description: 'Not found')]
    public function destroy(int $id)
    {

        $variant = productVariant::findOrFail($id);
        $variant->delete();

        return response()->json(['message' => 'تم حذف المنتج بنجاح'], 201);
    }
}
