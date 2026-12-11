<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Product;
use OpenApi\Attributes as OA;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class ProductController extends Controller
{
    #[OA\Get(
        path: '/api/productsPublic',
        description: 'List active products',
        summary: 'List active products',
        tags: ['Public - Products'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(ref: '#/components/parameters/page')]
    #[OA\Parameter(name: 'search', in: 'query', required: false, schema: new OA\Schema(type: 'string'))]
    #[OA\Parameter(name: 'category_id', in: 'query', required: false, schema: new OA\Schema(type: 'integer'))]
    #[OA\Parameter(name: 'brand_id', in: 'query', required: false, schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 200, description: 'Success', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedPublicProductIndex'))]
    public function index()
    {
        $product = QueryBuilder::for(Product::query()->where('is_active', true))
            ->allowedFilters(
                AllowedFilter::exact('category_id'),
                AllowedFilter::exact('brand_id'),
                'name',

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
            ->with(['brand', 'category'])
            ->paginate(10)
            ->appends(request()->query());

        return response()->json($product, 200);
    }

    #[OA\Get(
        path: '/api/productsPublic/{id}',
        description: 'Get product',
        summary: 'Get product',
        tags: ['Public - Products'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 1)]
    #[OA\Response(response: 200, description: 'Success', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedPublicProductShow'))]
    #[OA\Response(response: 404, description: 'Not found')]
    public function show(int $id)
    {

        $product = Product::query()
            ->where('is_active', true)
            ->with(['brand', 'category'])
            ->findOrFail($id);

        return response()->json($product, 200);
    }
}
