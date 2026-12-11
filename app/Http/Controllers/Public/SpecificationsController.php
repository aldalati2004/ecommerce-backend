<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Specification;
use OpenApi\Attributes as OA;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class SpecificationsController extends Controller
{
    #[OA\Get(
        path: '/api/Publicspecification',
        description: 'List specifications',
        summary: 'List specifications',
        tags: ['Public - Specifications'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(ref: '#/components/parameters/page')]
    #[OA\Response(response: 200, description: 'Success', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedPublicSpecificationsIndex'))]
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

    #[OA\Get(
        path: '/api/Publicspecification/{id}',
        description: 'Get specification',
        summary: 'Get specification',
        tags: ['Public - Specifications'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 1)]
    #[OA\Response(response: 200, description: 'Success', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedPublicSpecificationsShow'))]
    #[OA\Response(response: 404, description: 'Not found')]
    public function show(int $id)
    {
        $specification = Specification::findOrFail($id);

        return response()->json($specification, 200);
    }
}
