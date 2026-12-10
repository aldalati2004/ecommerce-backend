<?php

namespace App\Http\Requests\Inventory;

use App\Support\StoreContext;
use Illuminate\Foundation\Http\FormRequest;

class StoreInventoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'product_variant_id' => ['required', 'integer', StoreContext::exists('product_variants')->whereNull('deleted_at')],
            'quantity' => 'required|integer|min:0',
        ];
    }

    public function messages(): array
    {
        return [
            'quantity.integer' => 'الكمية يجب أن تكون عدداً صحيحاً',
            'quantity.min' => 'الكمية لا يمكن أن تكون سالبة',
            'product_variant_id.exists' => ' نسخةالمنتج المحدد غير موجودة',
            'product_variant_id.unique' => 'يوجد سجل مخزون لهذا المنتج مسبقاً',
        ];
    }
}
