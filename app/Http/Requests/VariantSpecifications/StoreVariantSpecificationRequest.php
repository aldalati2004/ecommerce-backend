<?php

namespace App\Http\Requests\VariantSpecifications;

use Illuminate\Foundation\Http\FormRequest;

class StoreVariantSpecificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'product_variant_id' => [
                'required',
                'integer',
                'exists:product_variants,id,deleted_at,NULL',
            ],

            'specification_id' => [
                'required',
                'integer',
                'exists:specifications,id,deleted_at,NULL',
            ],

            'value' => ['required','string','max:255',],
        ];
    }
}
