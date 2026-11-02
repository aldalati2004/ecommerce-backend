<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Variant\StoreVariantRequest;
use App\Http\Requests\Variant\UpdateVariantRequest;
use App\Http\Resources\Public\ProductVariantResource;
use App\Models\productVariant;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class productVariantsController extends Controller
{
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

    public function show(int $id)
    {
        $variant = productVariant::with('product')
            ->findOrFail($id);

        return response()->json($variant, 200);
    }
    public function store(StoreVariantRequest $request)
    {
        $validated = $request->validated();
        $variant = productVariant::create($validated);
        $variant->load(['product']);
        return response()->json(['message' => 'create variant successfully', 'variant' => $variant], 200);
    }

    public function update(UpdateVariantRequest $request, int $id)
    {
        $variant = productVariant::findOrFail($id);
        $validated = $request->validated();
        $variant->update($validated);
        $variant->load('product');
        return response()->json(['message' => 'update variant successfully', 'variant' => $variant], 200);
    }

    public function destroy(int $id)
    {

        $variant = productVariant::findOrFail($id);
        $variant->delete();
        return response()->json(['message' => 'تم حذف المنتج بنجاح'], 201);
    }
}
