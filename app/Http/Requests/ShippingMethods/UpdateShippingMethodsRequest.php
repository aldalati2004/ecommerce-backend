<?php

namespace App\Http\Requests\ShippingMethods;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateShippingMethodsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'sometimes|string|max:255|unique:shipping_methods,name',
            'cost' => 'sometimes|numeric|min:0',
            'estimated_days' => 'sometimes|integer'
        ];
    }
}
