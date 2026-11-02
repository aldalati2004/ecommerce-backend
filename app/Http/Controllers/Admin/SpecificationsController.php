<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Specification\StoreSpecificationRequest;
use App\Http\Requests\Specification\UpdateSpecificationRequest;
use App\Models\Specification;

use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class SpecificationsController extends Controller
{
    public function index()
    {
        $specification = QueryBuilder::for(Specification::query())
            ->allowedFilters(
                'name',

                AllowedFilter::callback(
                    'search',
                    function ($query, $value) {
                        $query->where(function ($query) use ($value) {
                            $query->where('name', 'ILIKE', "%{$value}%");
                        });
                    }
                ),
            )
            ->allowedSorts('name', 'created_at')
            ->paginate(10)
            ->appends(request()->query());
        return response()->json($specification, 200);
    }
    public function show(int $id)
    {
        $specification = Specification::findOrFail($id);

        return response()->json($specification, 200);
    }
    
    public function store(StoreSpecificationRequest $request)
    {
        $validated = $request->validated();
        $specification = Specification::create($validated);
        return response()->json(['message' => 'specification create successfully', 'specification' => $specification], 201);
    }

    public function update(UpdateSpecificationRequest $request, int $id)
    {
        $specification = Specification::findOrFail($id);
        $validated = $request->validated();
        $specification->update($validated);
        return response()->json(
            [
                'message' => 'specification update successfully',
                'specification' => $specification->fresh()
            ],
            200
        );
    }

    public function destroy(int $id)
    {

        $specification = Specification::findOrFail($id);
        $specification->delete();
        return response()->json(['message' => 'specification delete successfully '], 200);
    }
}
