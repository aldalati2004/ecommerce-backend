<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\ProductImages;
use OpenApi\Attributes as OA;

class ProductImagesController extends Controller
{
    #[OA\Get(
        path: '/api/productsImagePublic',
        description: 'List product images',
        summary: 'List product images',
        tags: ['Public - Product Images'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(ref: '#/components/parameters/page')]
    #[OA\Response(response: 200, description: 'Success', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedPublicProductImagesIndex'))]
    public function index()
    {
        $images = ProductImages::with(['product'])->paginate(10);

        return response()->json($images, 200);
    }

    #[OA\Get(
        path: '/api/productsImagePublic/{productId}',
        description: 'List the images of a product. An empty list is returned when there are no matches.',
        summary: 'List images of a product',
        operationId: '13c8e04db09bc90674798591ecfcceda',
        tags: ['Public - Product Images'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(name: 'productId', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 1)]
    #[OA\Response(response: 200, description: 'Success', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedPublicProductImagesShow'))]
    public function show(int $productId)
    {

        $images = ProductImages::where('product_id', $productId)->get();

        return response()->json($images, 200);
    }

    #[OA\Get(
        path: '/api/productsImagePublic/{productId}/images/{imageId}',
        description: 'Get the stored image metadata for a product',
        summary: 'Get product image metadata',
        tags: ['Public - Product Images'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(name: 'productId', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 1)]
    #[OA\Parameter(name: 'imageId', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 1)]
    #[OA\Response(response: 200, description: 'Success', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedPublicProductImagesShowProductImage'))]
    #[OA\Response(response: 404, description: 'Not found')]
    public function showProductImage(int $productId, int $imageId)
    {
        $image = ProductImages::where('product_id', $productId)
            ->where('id', $imageId)
            ->firstOrFail();

        return response()->json($image, 200);
    }
}
