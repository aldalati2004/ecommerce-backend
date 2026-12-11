<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Specification\StoreSpecificationRequest;
use App\Http\Requests\Specification\UpdateSpecificationRequest;
use App\Models\Specification;
use OpenApi\Attributes as OA;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class SpecificationsController extends Controller
{
    #[OA\Get(
        path: '/api/AdminSpecification',
        description: 'List specifications',
        summary: 'List specifications',
        security: [['Bearer' => []]],
        tags: ['Admin - Specifications'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(ref: '#/components/parameters/page')]
    #[OA\Response(response: 200, description: 'Success', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedAdminSpecificationsIndex'))]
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
        path: '/api/AdminSpecification/{id}',
        description: 'Get specification',
        summary: 'Get specification',
        security: [['Bearer' => []]],
        tags: ['Admin - Specifications'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 1)]
    #[OA\Response(response: 200, description: 'Success', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedAdminSpecificationsShow'))]
    #[OA\Response(response: 404, description: 'Not found')]
    public function show(int $id)
    {
        $specification = Specification::findOrFail($id);

        return response()->json($specification, 200);
    }

    #[OA\Post(
        path: '/api/AdminSpecification',
        description: 'Create specification',
        summary: 'Create specification',
        security: [['Bearer' => []]],
        tags: ['Admin - Specifications'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\RequestBody(
        content: new OA\MediaType(
            mediaType: 'application/json',
            schema: new OA\Schema(type: 'object')
        )
    )]
    #[OA\Response(response: 201, description: 'Success', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedAdminSpecificationsStore'))]
    #[OA\Response(response: 422, description: 'Validation error')]
    public function store(StoreSpecificationRequest $request)
    {
        $validated = $request->validated();
        $specification = Specification::create($validated);

        return response()->json(['message' => 'specification create successfully', 'specification' => $specification], 201);
    }

    #[OA\Put(
        path: '/api/AdminSpecification/{id}',
        description: 'Update specification',
        summary: 'Update specification',
        security: [['Bearer' => []]],
        tags: ['Admin - Specifications'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 1)]
    #[OA\RequestBody(
        content: new OA\MediaType(
            mediaType: 'application/json',
            schema: new OA\Schema(type: 'object')
        )
    )]
    #[OA\Response(response: 200, description: 'Success', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedAdminSpecificationsUpdate'))]
    #[OA\Response(response: 404, description: 'Not found')]
    #[OA\Response(response: 422, description: 'Validation error')]
    public function update(UpdateSpecificationRequest $request, int $id)
    {
        $specification = Specification::findOrFail($id);
        $validated = $request->validated();
        $specification->update($validated);

        return response()->json(
            [
                'message' => 'specification update successfully',
                'specification' => $specification->fresh(),
            ],
            200
        );
    }

    #[OA\Delete(
        path: '/api/AdminSpecification/{id}',
        description: 'Delete specification',
        summary: 'Delete specification',
        security: [['Bearer' => []]],
        tags: ['Admin - Specifications'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 1)]
    #[OA\Response(response: 200, description: 'Deleted', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedMessage'))]
    #[OA\Response(response: 404, description: 'Not found')]
    public function destroy(int $id)
    {

        $specification = Specification::findOrFail($id);
        $specification->delete();

        return response()->json(['message' => 'specification delete successfully '], 200);
    }
}
