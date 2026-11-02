<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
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
}
