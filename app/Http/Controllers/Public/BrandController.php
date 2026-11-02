<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Brand as ModelsBrand;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class BrandController extends Controller
{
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

    public function show(int $id)
    {
        $brand = ModelsBrand::where('is_active', true)->findOrFail($id);
        return response()->json($brand, 200);
    }
}
