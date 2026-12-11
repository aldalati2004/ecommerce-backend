<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\VariantSpecifications;
use OpenApi\Attributes as OA;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class VariantSpecificationsController extends Controller
{
    #[OA\Get(
        path: '/api/Publicspecificationvariant',
        description: 'List variant specifications',
        summary: 'List variant specifications',
        tags: ['Public - Specifications'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(ref: '#/components/parameters/page')]
    #[OA\Response(response: 200, description: 'Success', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedPublicVariantSpecificationsIndex'))]
    public function index()
    {
        $variantSpecifications = QueryBuilder::for(
            VariantSpecifications::query()
                ->whereHas('productVariant', function ($query) {
                    $query->whereHas('product', function ($productQuery) {
                        $productQuery->where('is_active', true);
                    });
                })
                ->with(['specification', 'productVariant'])
        )
            ->allowedFilters(
                AllowedFilter::exact('product_variant_id'),
                AllowedFilter::exact('specification_id'),
                AllowedFilter::callback('search', function ($query, $value) {
                    $query->where(function ($q) use ($value) {
                        $q->where('value', 'ILIKE', "%{$value}%")
                            ->orWhereHas('specification', function ($specQuery) use ($value) {
                                $specQuery->where('name', 'ILIKE', "%{$value}%");
                            });
                    });
                }),
            )
            ->allowedSorts(
                'product_variant_id',
                'specification_id',
                'value',
                'created_at',
            )
            ->paginate(10)
            ->appends(request()->query());

        return response()->json($variantSpecifications, 200);
    }

    #[OA\Get(
        path: '/api/Publicspecificationvariant/{id}',
        description: 'Get variant specification',
        summary: 'Get variant specification',
        tags: ['Public - Specifications'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 1)]
    #[OA\Response(response: 200, description: 'Success', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedPublicVariantSpecificationsShow'))]
    #[OA\Response(response: 404, description: 'Not found')]
    public function show(int $id)
    {
        $variantSpecification = VariantSpecifications::query()
            ->whereKey($id)
            ->whereHas('productVariant', function ($query) {
                $query->whereHas('product', function ($productQuery) {
                    $productQuery->where('is_active', true);
                });
            })
            ->with(['specification', 'productVariant'])
            ->firstOrFail();

        return response()->json($variantSpecification, 200);
    }
}
