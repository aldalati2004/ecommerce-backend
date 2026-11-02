<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\ShippingMethods;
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
}
