<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Category\StoreCategoryRequest;
use App\Http\Requests\Category\UpdateCategoryRequest;
use App\Models\Category;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class CategoryController extends Controller
{
    public function index()
    {
        $category = QueryBuilder::for(Category::query())
            ->allowedFilters(
                'name',
                'description',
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
            ->allowedSorts('name', 'created_at')
            ->paginate(10)
            ->appends(request()->query());
        return response()->json($category, 200);
    }
    public function show(int $id)
    {
        $category = Category::findOrFail($id);

        return response()->json($category, 200);
    }

    public function store(StoreCategoryRequest $request)
    {
        $validated = $request->validated();
        $category = Category::create($validated);
        return response()->json(['message' => 'تم انشاء  الفئة بنجاح', 'category' => $category], 201);
    }

    public function update(UpdateCategoryRequest $request, int $id)
    {
        $category = Category::findOrFail($id);
        $validated = $request->validated();
        $category->update($validated);
        return response()->json(['message' => 'تم تحديث  الفئة بنجاح'], 201);
    }

    public function destroy(int $id)
    {

        $category = Category::findOrFail($id);
        $category->delete();
        return response()->json(['message' => 'category delete successfully '], 200);
    }
}
