<?php

namespace App\Http\Requests\Payment;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StorePaymentRequest extends FormRequest
{
    
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
             'sale_order_id'=>'required|integer|exists:sale_orders,id',
             'payment_method_id'=>'required|integer|exists:payment_methods,column',
             'amount'=>['required', 'numeric', 'gt:0'],
        ];
    }
}
