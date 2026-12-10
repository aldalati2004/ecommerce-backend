<?php

namespace App\Http\Requests\Variant;

use App\Support\StoreContext;
use Illuminate\Foundation\Http\FormRequest;

class StoreVariantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'product_id' => ['required', 'integer', StoreContext::exists('products')->whereNull('deleted_at')],
            'sku' => ['required', 'string', 'max:255', StoreContext::unique('product_variants', 'sku')],
            'price' => 'required|numeric|min:0',
        ];
    }
}
