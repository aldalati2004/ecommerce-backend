<?php

namespace App\Http\Requests\Variant;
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
            'product_id' => 'required|integer|exists:products,id',
            'sku'        => 'required|string|max:255|unique:product_variants,sku',
            'price'      => 'required|numeric|min:0',
        ];
    }
}
