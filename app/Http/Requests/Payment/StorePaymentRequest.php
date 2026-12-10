<?php

namespace App\Http\Requests\Payment;

use Illuminate\Foundation\Http\FormRequest;
use App\Support\StoreContext;

class StorePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'sale_order_id' => ['required', 'integer', StoreContext::exists('sale_orders')->whereNull('deleted_at')],
            'payment_method_id' => [
                'required',
                'integer',
                StoreContext::exists('payment_methods')->where('is_active', true)->whereNull('deleted_at'),
            ],
            'amount' => ['required', 'numeric', 'gt:0'],
        ];
    }
}
