<?php

namespace App\Http\Requests\Product;

use App\Support\StoreContext;
use Illuminate\Foundation\Http\FormRequest;

class StoreProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'category_id' => ['required', 'integer', StoreContext::exists('categories')->whereNull('deleted_at')],
            'brand_id' => ['required', 'integer', StoreContext::exists('brands')->whereNull('deleted_at')],
            'name' => ['required', 'string', 'max:255', StoreContext::unique('products', 'name')],
            'description' => 'sometimes|string',
            'is_active' => 'sometimes|boolean',
        ];
    }
}
