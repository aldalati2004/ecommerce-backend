<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class CategoryController extends Controller
{
    #[OA\Get(
        path: '/api/viewCategoryPublic',
        description: 'List active categories',
        summary: 'List active categories',
        tags: ['Public - Categories'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(ref: '#/components/parameters/page')]
    #[OA\Parameter(name: 'in_stock', in: 'query', required: false, description: 'Only categories with available products in the selected store and branch.', schema: new OA\Schema(type: 'boolean'))]
    #[OA\Parameter(name: 'has_inventory', in: 'query', required: false, description: 'Only categories with a branch inventory record, including sold-out products.', schema: new OA\Schema(type: 'boolean'))]
    #[OA\Response(response: 200, description: 'Success', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedPublicCategoryIndex'))]
    public function index(Request $request)
    {
        $inStock = $request->boolean('in_stock');
        $category = QueryBuilder::for(Category::query()->where('is_active', true))
            ->when($inStock || $request->boolean('has_inventory'), fn ($query) => $query->whereHas(
                'products', fn ($products) => $products->where('is_active', true)->whereHas(
                    'productVariants.inventory',
                    fn ($inventory) => $inventory->when($inStock, fn ($stock) => $stock->where('quantity', '>', 0))
                )
            ))
            ->allowedFilters(
                'name',
                'description',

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

        return response()->json($category, 200);
    }

    #[OA\Get(
        path: '/api/viewCategoryPublic/{id}',
        description: 'Get category',
        summary: 'Get category',
        tags: ['Public - Categories'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 1)]
    #[OA\Response(response: 200, description: 'Success', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedPublicCategoryShow'))]
    #[OA\Response(response: 404, description: 'Not found')]
    public function show(int $id)
    {
        $category = Category::where('is_active', true)->findOrFail($id);

        return response()->json($category, 200);
    }
}
