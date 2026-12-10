<?php

namespace App\Http\Requests\ShippingMethods;

use App\Support\StoreContext;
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
            'name' => ['sometimes', 'string', 'max:255', StoreContext::unique('shipping_methods', 'name')->ignore($this->route('id'))],
            'cost' => 'sometimes|numeric|min:0',
            'estimated_days' => 'sometimes|integer',
        ];
    }
}
