<?php

namespace App\Http\Requests\Product;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'category_id' => 'sometimes|integer|exists:categories,id',
            'brand_id' => 'sometimes|integer|exists:brands,id',
            'name' => 'sometimes|string|max:255|unique:products,name,' . $this->route('id'),
            'description' => 'sometimes|string',
            'is_active' => 'sometimes|boolean'
        ];
    }
}
