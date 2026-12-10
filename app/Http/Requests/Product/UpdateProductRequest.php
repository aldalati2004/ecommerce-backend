<?php

namespace App\Http\Requests\Product;

use App\Support\StoreContext;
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
            'category_id' => ['sometimes', 'integer', StoreContext::exists('categories')->whereNull('deleted_at')],
            'brand_id' => ['sometimes', 'integer', StoreContext::exists('brands')->whereNull('deleted_at')],
            'name' => ['sometimes', 'string', 'max:255', StoreContext::unique('products', 'name')->ignore($this->route('id'))],
            'description' => 'sometimes|string',
            'is_active' => 'sometimes|boolean',
        ];
    }
}
