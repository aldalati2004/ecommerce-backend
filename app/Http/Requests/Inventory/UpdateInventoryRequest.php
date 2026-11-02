<?php

namespace App\Http\Requests\Inventory;

use Illuminate\Foundation\Http\FormRequest;

class UpdateInventoryRequest extends FormRequest
{

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'product_variant_id' => 'sometimes|integer|exists:product_variants,id',
            'quantity' => 'sometimes|integer|min:0',

        ];
    }

    public function messages(): array
    {
        return [
            'quantity.integer' => 'الكمية يجب أن تكون عدداً صحيحاً.',
            'quantity.min' => 'الكمية لا يمكن أن تكون سالبة.',
            'product_variant_id.exists' => 'الـ Variant المحدد غير موجود.',
            'product_variant_id.unique' => 'يوجد سجل مخزون لهذا الـ Variant مسبقاً.',
        ];
    }
}
