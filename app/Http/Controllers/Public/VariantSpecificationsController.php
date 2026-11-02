<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\VariantSpecifications;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class VariantSpecificationsController extends Controller
{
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
