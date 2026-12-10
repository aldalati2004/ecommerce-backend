<?php

namespace App\Http\Requests\VariantSpecifications;

use App\Support\StoreContext;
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
                StoreContext::exists('product_variants')->whereNull('deleted_at'),
            ],
            'specification_id' => [
                'sometimes',
                'required',
                'integer',
                StoreContext::exists('specifications')->whereNull('deleted_at'),
            ],

            'value' => ['sometimes', 'required', 'string', 'max:255'],

        ];
    }
}
