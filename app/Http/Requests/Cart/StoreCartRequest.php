<?php

namespace App\Http\Requests\Cart;

use App\Support\StoreContext;
use Illuminate\Foundation\Http\FormRequest;

class StoreCartRequest extends FormRequest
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

            'quantity' => [
                'required',
                'integer',
                'min:1',
            ],
            'expected_unit_price' => ['required_with:expected_currency', 'filled', 'string', 'regex:/\A\d{1,20}(?:\.\d{1,4})?\z/'],
            'expected_currency' => ['required_with:expected_unit_price', 'filled', 'string', 'regex:/\A[A-Z]{3}\z/'],
            'expected_cart_quantity' => ['sometimes', 'required', 'integer', 'min:0'],
        ];
    }
}
