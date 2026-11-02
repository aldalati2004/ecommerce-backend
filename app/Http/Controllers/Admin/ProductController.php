<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Product\StoreProductRequest;
use App\Http\Requests\Product\UpdateProductRequest;
use App\Http\Resources\Admin\ProductResources;
use App\Models\Product;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class ProductController extends Controller
{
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
            ->allowedSorts('name', 'created_at','updated_at')
            ->with(['brand', 'category'])
            ->paginate(10)
            ->appends(request()->query());
        return ProductResources::collection($product);
    }

    public function show(int $id)
    {
        $product = Product::with(['brand', 'category'])
            ->findOrFail($id);
        return response()->json($product, 200);
    }

    public function store(StoreProductRequest $request)
    {
        $validated = $request->validated();
        $product = Product::create($validated);
        $product->load(['brand', 'category']);
        return response()->json(['message' => 'تم إنشاء المنتج بنجاح', 'product' => $product], 201);
    }

    public function update(UpdateProductRequest $request, int $id)
    {

        $product = Product::findOrFail($id);
        $validated = $request->validated();
        $product->update($validated);
        $product->load(['brand', 'category']);
        return response()->json(['message' => 'تم تحديث المنتج بنجاح', 'product' => $product], 200);
    }

    public function destroy(int $id)
    {

        $product = Product::findOrFail($id);
        $product->delete();
        return response()->json(['message' => 'تم حذف المنتج بنجاح'], 200);
    }
}
