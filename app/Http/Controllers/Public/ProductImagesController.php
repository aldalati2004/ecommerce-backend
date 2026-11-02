<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\ProductImages;

class ProductImagesController extends Controller
{
    public function index()
    {
        $images = ProductImages::with(['product'])->paginate(10);
        return response()->json($images, 200);
    }

    public function show(int $productId)
    {

        $images  = ProductImages::where('product_id', $productId)->get;
        return response()->json($images, 200);
    }

    public function showProductImage(int $productId, int $imageId)
    {
        $image = ProductImages::where('product_id', $productId)
            ->where('id', $imageId)
            ->firstOrFail();

        return response()->json($image, 200);
    }
}
