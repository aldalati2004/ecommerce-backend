<?php

namespace App\Http\Requests\ShippingMethods;

use App\Support\StoreContext;
use Illuminate\Foundation\Http\FormRequest;

class StoreShippingMethodsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', StoreContext::unique('shipping_methods', 'name')],
            'cost' => 'required|numeric|min:0',
            'estimated_days' => 'required|integer',
        ];
    }

    public function messages()
    {
        return [
            'name' => 'The shipping method name must be unique and is required.',
        ];
    }
}
