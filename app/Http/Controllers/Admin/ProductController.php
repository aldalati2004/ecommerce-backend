<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Product\StoreProductRequest;
use App\Http\Requests\Product\UpdateProductRequest;
use App\Http\Resources\Admin\ProductResources;
use App\Models\Product;
use OpenApi\Attributes as OA;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class ProductController extends Controller
{
    #[OA\Get(
        path: '/api/Product',
        description: 'List products',
        summary: 'List products',
        security: [['Bearer' => []]],
        tags: ['Admin - Products'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(ref: '#/components/parameters/page')]
    #[OA\Response(response: 200, description: 'Success', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedAdminProductIndex'))]
    public function index()
    {
        $product = QueryBuilder::for(Product::class)
            ->allowedFilters(
                AllowedFilter::exact('category_id'),
                AllowedFilter::exact('brand_id'),
                'name',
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
            ->defaultSort('-created_at')
            ->allowedSorts('name', 'created_at', 'updated_at')
            ->with(['brand', 'category', 'thumbnail'])
            ->paginate(10)
            ->appends(request()->query());

        return ProductResources::collection($product);
    }

    #[OA\Get(
        path: '/api/Product/{id}',
        description: 'Get product',
        summary: 'Get product',
        security: [['Bearer' => []]],
        tags: ['Admin - Products'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 1)]
    #[OA\Response(response: 200, description: 'Success', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedAdminProductShow'))]
    #[OA\Response(response: 404, description: 'Not found')]
    public function show(int $id)
    {
        $product = Product::with(['brand', 'category'])
            ->findOrFail($id);

        return response()->json($product, 200);
    }

    #[OA\Post(
        path: '/api/Product',
        description: 'Create product',
        summary: 'Create product',
        security: [['Bearer' => []]],
        tags: ['Admin - Products'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\RequestBody(
        content: new OA\MediaType(
            mediaType: 'application/json',
            schema: new OA\Schema(
                required: ['category_id', 'brand_id', 'name'],
                properties: [
                    new OA\Property(property: 'category_id', type: 'integer', example: 1),
                    new OA\Property(property: 'brand_id', type: 'integer', example: 1),
                    new OA\Property(property: 'name', type: 'string', example: 'Sneakers'),
                    new OA\Property(property: 'description', type: 'string'),
                ]
            )
        )
    )]
    #[OA\Response(response: 201, description: 'Success', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedAdminProductStore'))]
    #[OA\Response(response: 422, description: 'Validation error')]
    public function store(StoreProductRequest $request)
    {
        $validated = $request->validated();
        $product = Product::create($validated);
        $product->load(['brand', 'category']);

        return response()->json(['message' => 'تم إنشاء المنتج بنجاح', 'product' => $product], 201);
    }

    #[OA\Put(
        path: '/api/Product/{id}',
        description: 'Update product',
        summary: 'Update product',
        security: [['Bearer' => []]],
        tags: ['Admin - Products'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 1)]
    #[OA\RequestBody(
        content: new OA\MediaType(
            mediaType: 'application/json',
            schema: new OA\Schema(type: 'object')
        )
    )]
    #[OA\Response(response: 200, description: 'Success', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedAdminProductUpdate'))]
    #[OA\Response(response: 404, description: 'Not found')]
    #[OA\Response(response: 422, description: 'Validation error')]
    public function update(UpdateProductRequest $request, int $id)
    {

        $product = Product::findOrFail($id);
        $validated = $request->validated();
        $product->update($validated);
        $product->load(['brand', 'category']);

        return response()->json(['message' => 'تم تحديث المنتج بنجاح', 'product' => $product], 200);
    }

    #[OA\Delete(
        path: '/api/Product/{id}',
        description: 'Delete product',
        summary: 'Delete product',
        security: [['Bearer' => []]],
        tags: ['Admin - Products'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 1)]
    #[OA\Response(response: 200, description: 'Deleted', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedMessage'))]
    #[OA\Response(response: 404, description: 'Not found')]
    public function destroy(int $id)
    {

        $product = Product::findOrFail($id);
        $product->delete();

        return response()->json(['message' => 'تم حذف المنتج بنجاح'], 200);
    }
}
