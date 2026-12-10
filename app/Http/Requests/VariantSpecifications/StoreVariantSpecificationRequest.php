<?php

namespace App\Http\Requests\VariantSpecifications;

use App\Support\StoreContext;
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
                StoreContext::exists('product_variants')->whereNull('deleted_at'),
            ],

            'specification_id' => [
                'required',
                'integer',
                StoreContext::exists('specifications')->whereNull('deleted_at'),
            ],

            'value' => ['required', 'string', 'max:255'],
        ];
    }
}
