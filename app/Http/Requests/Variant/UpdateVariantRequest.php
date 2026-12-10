<?php

namespace App\Http\Requests\Variant;

use App\Support\StoreContext;
use Illuminate\Foundation\Http\FormRequest;

class UpdateVariantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('id');

        return [
            'product_id' => ['sometimes', 'required', 'integer', StoreContext::exists('products')->whereNull('deleted_at')],

            'sku' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                StoreContext::unique('product_variants', 'sku')->ignore($id),
            ],

            'price' => 'sometimes|required|numeric|min:0',
        ];
    }
}
