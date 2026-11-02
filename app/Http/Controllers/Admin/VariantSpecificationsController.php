<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\VariantSpecifications\StoreVariantSpecificationRequest;
use App\Http\Requests\VariantSpecifications\UpdateVariantSpecificationRequest;
use App\Models\VariantSpecifications;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class VariantSpecificationsController extends Controller
{
    public function index()
    {
        $variant = QueryBuilder::for(VariantSpecifications::query())
            ->allowedFilters(
                AllowedFilter::exact('product_variant_id'),
                AllowedFilter::exact('specification_id'),
                AllowedFilter::exact('value'),

                AllowedFilter::callback('search', function ($qyrey, $value) {
                    $qyrey->where(function ($query) use ($value) {
                        $query->where('value', 'ILIKE', "%{$value}%");
                    });
                }),
            )->allowedSorts(
                'product_variant_id',
                'specification_id',
                'value',
                'created_at',
            )->with('specification')
            ->paginate(10)
            ->appends(request()->query());
        return response()->json($variant, 200);
    }

    public function show(int $id)
    {
        $variant = VariantSpecifications::findOrFail($id);

        return response()->json($variant, 200);
    }
    public function store(StoreVariantSpecificationRequest $request)
    {
        $validated = $request->validated();
        $variant = VariantSpecifications::create($validated);
        return response()->json([
            'message' => 'Variant Specifications create successfully',
            'Variant Specifications' => $variant
        ], 201);
    }

    public function update(UpdateVariantSpecificationRequest $request, int $id)
    {
        $variant = VariantSpecifications::findOrFail($id);
        $validated = $request->validated();
        $variant->update($validated);
        return response()->json(
            [
                'message' => 'Variant Specifications update successfully',
                'Variant Specifications' => $variant->fresh()
            ],
            200
        );
    }

    public function destroy(int $id)
    {

        $variant = VariantSpecifications::findOrFail($id);
        $variant->delete();
        return response()->json(['message' => 'Variant Specifications delete successfully '], 200);
    }
}