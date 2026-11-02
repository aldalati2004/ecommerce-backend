<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ShippingMethods\StoreShippingMethodsRequest;
use App\Http\Requests\ShippingMethods\UpdateShippingMethodsRequest;
use App\Models\ShippingMethods;
use Illuminate\Support\Facades\Log;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class ShippingMethodsController extends Controller
{


    public function index()
    {
        $shipMethod = QueryBuilder::for(ShippingMethods::query())
            ->allowedFilters(
                AllowedFilter::callback('search', function ($query, $value) {
                    $query->where('name', 'ILIKE', "%{$value}%");
                }),
                AllowedFilter::exact('cost'),
                AllowedFilter::exact('estimated_days'),
            )
            ->allowedSorts(
                'name',
                'cost',
                'estimated_days',
                'created_at',
                'updated_at'
            )
            ->defaultSort('-created_at')
            ->paginate(10)
            ->appends(request()->query());

        return response()->json($shipMethod, 200);
    }

    public function show(int $id)
    {
        $shipMethod = ShippingMethods::findOrFail($id);
        return response()->json($shipMethod, 200);
    }
    public function store(StoreShippingMethodsRequest $request)
    {

        $validated = $request->validated();
        ShippingMethods::create($validated);
        return response()->json(['message' => 'shipping method create successful'], 201);
    }

    public function update(UpdateShippingMethodsRequest $request, int $id)
    {
        $shipMethod = ShippingMethods::findOrFail($id);
        $validated = $request->validated();
        $shipMethod->update($validated);
        return response()->json(['message' => 'shipping method update successful'], 201);
    }

    public function destroy(int $id)
    {
        $shipMethod = ShippingMethods::findOrFail($id);
        $shipMethod->delete();
        return response()->json(['message' => 'shipping method delete successful'], 201);
    }
}
