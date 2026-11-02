<?php

namespace App\Http\Requests\Invoices;

use Illuminate\Foundation\Http\FormRequest;

class StoreInvoicesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'sale_order_id'=> 'required|exists:sale_orders,id',
            'invoice_number'=> 'required|unique:invoices,invoice_number'
            
        ];
    }
}
