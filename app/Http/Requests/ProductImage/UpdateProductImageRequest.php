<?php

namespace App\Http\Requests\ProductImage;

use App\Support\StoreContext;
use Illuminate\Foundation\Http\FormRequest;

class UpdateProductImageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'product_id' => [
                'sometimes',
                'integer',
                StoreContext::exists('products')->whereNull('deleted_at'),
            ],
            'is_primary' => 'sometimes|boolean',

            'image' => [
                'sometimes',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048',
            ],

        ];
    }
}
