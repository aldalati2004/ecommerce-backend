<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class CategoryController extends Controller
{
    public function index()
    {
        $category = QueryBuilder::for(Category::query()->where('is_active', true))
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

    public function show(int $id)
    {
           $category = Category::where('is_active', true)->findOrFail($id);
        return response()->json($category, 200);
    }
}
