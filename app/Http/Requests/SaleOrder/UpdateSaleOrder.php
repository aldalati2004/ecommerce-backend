<?php

namespace App\Http\Requests\SaleOrder;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateSaleOrder extends FormRequest
{
    public function authorize(): bool
    {
        return false;
    }


    public function rules(): array
    {

        return [
            'address_id' => 'required|integer|exists:addresses,id',
            'shipping_method_id' => 'required|integer|exists:shipping_methods,id',
        ];
    }
}
