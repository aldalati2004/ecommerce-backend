<?php

namespace App\Http\Requests\ProductImage;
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
                'exists:products,id',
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
