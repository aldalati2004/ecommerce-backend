<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class ProductResources extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'product id' => $this->id,
            'name' => $this->name,
            'is_active' => $this->is_active,
            'image_url' => $this->whenLoaded('thumbnail', fn ($image) => Storage::disk('public')->url($image->path), null),

            'category' => $this->whenLoaded('category', function ($category) {
                return [
                    'name' => $category->name,
                    'is_active' => $category->is_active,
                ];
            }),

            'brand' => $this->whenLoaded('brand', function ($brand) {
                return [
                    'name' => $brand->name,
                    'is_active' => $brand->is_active,
                ];
            }),

        ];
    }
}
