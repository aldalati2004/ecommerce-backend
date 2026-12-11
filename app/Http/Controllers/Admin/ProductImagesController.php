<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductImage\StoreProductImageRequest;
use App\Http\Requests\ProductImage\UpdateProductImageRequest;
use App\Models\ProductImages;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use OpenApi\Attributes as OA;
use Throwable;

class ProductImagesController extends Controller
{
    #[OA\Post(
        path: '/api/addimage',
        description: 'Add product image',
        summary: 'Add product image',
        security: [['Bearer' => []]],
        tags: ['Admin - Product Images'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\RequestBody(
        content: new OA\MediaType(
            mediaType: 'application/json',
            schema: new OA\Schema(
                properties: [
                    new OA\Property(property: 'product_id', type: 'integer', example: 1),
                    new OA\Property(property: 'image', type: 'string', example: 'https://...'),
                    new OA\Property(property: 'is_primary', type: 'boolean'),
                ]
            )
        )
    )]
    #[OA\Response(response: 201, description: 'Success', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedAdminProductImagesStore'))]
    #[OA\Response(response: 422, description: 'Validation error')]
    public function store(StoreProductImageRequest $request)
    {
        $validated = $request->validated();
        $path = $request->file('image')->store('photos', 'public');
        try {
            $image = DB::transaction(function () use ($validated, $path) {
                $product = Product::query()->lockForUpdate()->findOrFail($validated['product_id']);
                if ($validated['is_primary'] ?? false) {
                    $product->productImages()->where('is_primary', true)->update(['is_primary' => false]);
                }

                return $product->productImages()->create(['path' => $path, 'is_primary' => $validated['is_primary'] ?? false]);
            });
        } catch (Throwable $error) {
            Storage::disk('public')->delete($path);
            throw $error;
        }

        return response()->json([
            'message' => 'تمت إضافة صورة المنتج بنجاح',
            'image' => $image,
        ], 201);
    }

    #[OA\Put(
        path: '/api/updateimage/{id}',
        description: 'Update product image',
        summary: 'Update product image',
        security: [['Bearer' => []]],
        tags: ['Admin - Product Images'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 1)]
    #[OA\RequestBody(
        content: new OA\MediaType(
            mediaType: 'application/json',
            schema: new OA\Schema(type: 'object')
        )
    )]
    #[OA\Response(response: 200, description: 'Success', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedMessage'))]
    #[OA\Response(response: 404, description: 'Not found')]
    #[OA\Response(response: 422, description: 'Validation error')]
    public function update(UpdateProductImageRequest $request, int $id)
    {
        $validated = $request->validated();
        $path = $request->file('image')?->store('photos', 'public');
        if ($path) {
            $validated['path'] = $path;
        }
        unset($validated['image']);
        try {
            $oldPath = DB::transaction(function () use ($id, $validated) {
                $image = ProductImages::findOrFail($id);
                $product = Product::query()->lockForUpdate()->findOrFail($validated['product_id'] ?? $image->product_id);
                $image = ProductImages::query()->lockForUpdate()->findOrFail($id);
                if ($validated['is_primary'] ?? $image->is_primary) {
                    $product->productImages()->whereKeyNot($id)->where('is_primary', true)->update(['is_primary' => false]);
                }
                $oldPath = $image->path;
                $image->update($validated);

                return $oldPath;
            });
        } catch (Throwable $error) {
            if ($path) {
                Storage::disk('public')->delete($path);
            }
            throw $error;
        }
        if ($path) {
            Storage::disk('public')->delete($oldPath);
        }

        return response()->json(
            ['message' => 'تم تحديث صورة المنتج بنجاح'],
            200
        );
    }

    #[OA\Delete(
        path: '/api/deleteimage/{id}',
        description: 'Delete product image',
        summary: 'Delete product image',
        security: [['Bearer' => []]],
        tags: ['Admin - Product Images'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 1)]
    #[OA\Response(response: 200, description: 'Deleted', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedMessage'))]
    #[OA\Response(response: 404, description: 'Not found')]
    public function destroy(int $id)
    {

        $images = ProductImages::findOrFail($id);
        $images->delete();

        return response()->json(
            ['message' => 'Image product delete successfully '],
            200
        );
    }
}
