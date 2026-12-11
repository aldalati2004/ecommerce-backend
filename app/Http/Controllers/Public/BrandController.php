<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Brand as ModelsBrand;
use OpenApi\Attributes as OA;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class BrandController extends Controller
{
    #[OA\Get(
        path: '/api/viewbrandPublic',
        description: 'List active brands',
        summary: 'List active brands',
        tags: ['Public - Brands'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(ref: '#/components/parameters/page')]
    #[OA\Response(response: 200, description: 'Success', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedPublicBrandIndex'))]
    public function index()
    {
        $brand = QueryBuilder::for(ModelsBrand::query()->where('is_active', true))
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

        return response()->json($brand, 200);
    }

    #[OA\Get(
        path: '/api/viewbrandPublic/{id}',
        description: 'Get brand',
        summary: 'Get brand',
        tags: ['Public - Brands'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 1)]
    #[OA\Response(response: 200, description: 'Success', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedPublicBrandShow'))]
    #[OA\Response(response: 404, description: 'Not found')]
    public function show(int $id)
    {
        $brand = ModelsBrand::where('is_active', true)->findOrFail($id);

        return response()->json($brand, 200);
    }
}
