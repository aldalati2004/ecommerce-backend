<?php

namespace App\Http\Requests\Variant;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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
            'product_id' => 'sometimes|required|integer|exists:products,id',

            'sku' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                Rule::unique('product_variants', 'sku')->ignore($id),
            ],

            'price' => 'sometimes|required|numeric|min:0',
        ];
    }
}
