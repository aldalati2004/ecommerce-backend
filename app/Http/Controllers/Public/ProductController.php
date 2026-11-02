<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class ProductController extends Controller
{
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

    public function show(int $id)
    {

        $product = Product::query()
            ->where('is_active', true)
            ->with(['brand', 'category'])
            ->findOrFail($id);

        return response()->json($product, 200);
    }
}
