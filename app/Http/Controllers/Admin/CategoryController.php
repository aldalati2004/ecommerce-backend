<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Category\StoreCategoryRequest;
use App\Http\Requests\Category\UpdateCategoryRequest;
use App\Models\Category;
use OpenApi\Attributes as OA;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class CategoryController extends Controller
{
    #[OA\Get(
        path: '/api/indexCategory',
        description: 'List categories',
        summary: 'List categories',
        security: [['Bearer' => []]],
        tags: ['Admin - Categories'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(ref: '#/components/parameters/page')]
    #[OA\Response(response: 200, description: 'Success', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedAdminCategoryIndex'))]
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

    #[OA\Get(
        path: '/api/showCategory/{id}',
        description: 'Get category',
        summary: 'Get category',
        security: [['Bearer' => []]],
        tags: ['Admin - Categories'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 1)]
    #[OA\Response(response: 200, description: 'Success', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedAdminCategoryShow'))]
    #[OA\Response(response: 404, description: 'Not found')]
    public function show(int $id)
    {
        $category = Category::findOrFail($id);

        return response()->json($category, 200);
    }

    #[OA\Post(
        path: '/api/storeCategory',
        description: 'Create category',
        summary: 'Create category',
        security: [['Bearer' => []]],
        tags: ['Admin - Categories'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\RequestBody(
        content: new OA\MediaType(
            mediaType: 'application/json',
            schema: new OA\Schema(
                required: ['name'],
                properties: [
                    new OA\Property(property: 'name', type: 'string', example: 'Shoes'),
                    new OA\Property(property: 'description', type: 'string'),
                ]
            )
        )
    )]
    #[OA\Response(response: 201, description: 'Success', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedAdminCategoryStore'))]
    #[OA\Response(response: 422, description: 'Validation error')]
    public function store(StoreCategoryRequest $request)
    {
        $validated = $request->validated();
        $category = Category::create($validated);

        return response()->json(['message' => 'تم انشاء  الفئة بنجاح', 'category' => $category], 201);
    }

    #[OA\Put(
        path: '/api/updateCategory/{id}',
        description: 'Update category',
        summary: 'Update category',
        security: [['Bearer' => []]],
        tags: ['Admin - Categories'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 1)]
    #[OA\RequestBody(
        content: new OA\MediaType(
            mediaType: 'application/json',
            schema: new OA\Schema(
                properties: [
                    new OA\Property(property: 'name', type: 'string'),
                    new OA\Property(property: 'description', type: 'string'),
                ]
            )
        )
    )]
    #[OA\Response(response: 201, description: 'Success', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedMessage'))]
    #[OA\Response(response: 404, description: 'Not found')]
    #[OA\Response(response: 422, description: 'Validation error')]
    public function update(UpdateCategoryRequest $request, int $id)
    {
        $category = Category::findOrFail($id);
        $validated = $request->validated();
        $category->update($validated);

        return response()->json(['message' => 'تم تحديث  الفئة بنجاح'], 201);
    }

    #[OA\Delete(
        path: '/api/destroyCategoyr/{id}',
        description: 'Delete category',
        summary: 'Delete category',
        security: [['Bearer' => []]],
        tags: ['Admin - Categories'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 1)]
    #[OA\Response(response: 200, description: 'Deleted', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedMessage'))]
    #[OA\Response(response: 404, description: 'Not found')]
    public function destroy(int $id)
    {

        $category = Category::findOrFail($id);
        $category->delete();

        return response()->json(['message' => 'category delete successfully '], 200);
    }
}
