<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductImage\StoreProductImageRequest;
use App\Http\Requests\ProductImage\UpdateProductImageRequest;
use App\Models\ProductImages;
use Illuminate\Support\Facades\Storage;

class ProductImagesController extends Controller
{


    public function store(StoreProductImageRequest $request)
    {
        $validated = $request->validated();
        $path = $request->file('image')->store('photos', 'public');
        $image = ProductImages::create([
            'product_id' => $validated['product_id'],
            'path' => $path,
            'is_primary' => $validated['is_primary'] ?? false,
        ]);
        return response()->json([
            'message' => 'تمت إضافة صورة المنتج بنجاح',
            'image' => $image,
        ], 201);
    }
    public function update(UpdateProductImageRequest $request, int $id)
    {
        $image = ProductImages::findOrFail($id);
        $validated = $request->validated();

        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('photos', 'public');
            Storage::disk('public')->delete($image->path);
            $validated['path'] = $path;
        }

        unset($validated['image']);
        $image->update($validated);

        return response()->json(
            ['message' => 'تم تحديث صورة المنتج بنجاح'],
            200
        );
    }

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
