<?php

namespace App\Http\Requests\VariantSpecifications;

use Illuminate\Foundation\Http\FormRequest;

class UpdateVariantSpecificationRequest extends FormRequest
{

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {

        $id = $this->route('id');

        return [
            'product_variant_id' => [
                'sometimes',
                'required',
                'integer',
                'exists:product_variants,id,deleted_at,NULL',
            ],
            'specification_id' => [
                'sometimes',
                'required',
                'integer',
                'exists:specifications,id,deleted_at,NULL',
            ],

            'value' => ['sometimes', 'required', 'string', 'max:255',],

        ];
    }
}
