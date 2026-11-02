<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Brand\StoreBrandRequest;
use App\Http\Requests\Brand\UpdateBrandRequest;
use App\Models\Brand as ModelsBrand;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class BrandController extends Controller
{

    public function index()
    {
        $brand = QueryBuilder::for(ModelsBrand::query())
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
        return response()->json($brand, 200);
    }
    public function show(int $id)
    {
        $brand = ModelsBrand::findOrFail($id);

        return response()->json($brand, 200);
    }
    public function store(StoreBrandRequest $request)
    {
        $validated = $request->validated();
        $brand = ModelsBrand::create($validated);
        return response()->json(['message' => 'تم انشاء العلامة التجارية بنجاح', 'brand' => $brand], 201);
    }

    public function update(UpdateBrandRequest $request, int $id)
    {
        $brand = ModelsBrand::findOrFail($id);
        $validated = $request->validated();
        $brand->update($validated);
        return response()->json(
            [
                'message' => 'تم تحديث العلامة التجارية بنجاح',
                'brand' => $brand->fresh()
            ],
            200
        );
    }

    public function destroy(int $id)
    {

        $brand = ModelsBrand::findOrFail($id);
        $brand->delete();
        return response()->json(['message' => 'Brand delete successfully '], 200);
    }
}
