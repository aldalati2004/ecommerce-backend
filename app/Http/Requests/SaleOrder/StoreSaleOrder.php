<?php

namespace App\Http\Requests\SaleOrder;

use App\Support\StoreContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSaleOrder extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {

        return [
            'address_id' => [
                'required',
                'integer',
                Rule::exists('addresses', 'id')
                    ->where('user_id', $this->user()->id)->whereNull('deleted_at'),
            ],

            'shipping_method_id' => [
                'required',
                'integer',
                StoreContext::exists('shipping_methods')->whereNull('deleted_at'),
            ],

            'payment_method_id' => $this->routeIs('sham-cash.checkout') ? ['prohibited'] : [
                'nullable',
                'integer',
                StoreContext::exists('payment_methods')->where('is_active', true)->whereNull('deleted_at'),
            ],
            'expected_address_token' => ['sometimes', 'required', 'string', 'regex:/\A[a-f0-9]{64}\z/'],
            'expected_cart_token' => ['sometimes', 'required', 'string', 'regex:/\A[a-f0-9]{64}\z/'],
            'expected_total' => ['required_with:expected_currency', 'string', 'regex:/\A\d{1,12}(?:\.\d{1,4})?\z/'],
            'expected_currency' => ['required_with:expected_total', 'string', 'regex:/\A[A-Z]{3}\z/'],
        ];
    }
}
