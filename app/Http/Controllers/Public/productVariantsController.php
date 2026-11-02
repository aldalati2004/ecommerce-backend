<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Resources\Public\ProductVariantResource;
use App\Models\productVariant;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class productVariantsController extends Controller
{
    public function index()
    {

        $variant = QueryBuilder::for(productVariant::query())
            ->whereHas('product', function ($query) {
                $query->where('is_active', true);
            })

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
            )
            ->allowedSorts('id', 'product_id', 'price',)
            ->with(['product', 'inventory'])
            ->paginate(10)
            ->appends(request()->query());

        return ProductVariantResource::collection($variant);
    }

    public function viewoneversionproduct(int $productId, int $variantId)
    {
        $variant = productVariant::where('product_id', $productId)
            ->where('id', $variantId)
            ->whereHas('product', function ($query) {
                $query->where('is_active', true);
            })->with(['inventory'])
            ->firstOrFail();
        return new ProductVariantResource($variant);
    }

    public function indexByProduct(int $productId)
    {
        $variant = productVariant::where('product_id', $productId)
            ->firstOrFail();
        return response()->json($variant, 200);
    }
}
