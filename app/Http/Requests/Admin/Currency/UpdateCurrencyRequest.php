<?php

namespace App\Http\Requests\Admin\Currency;

use App\Support\StoreContext;
use Illuminate\Foundation\Http\FormRequest;

class UpdateCurrencyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('id');

        return [
            'code' => ['sometimes', 'string', 'size:3', StoreContext::unique('currencies', 'code')->ignore($id)],
            'name' => 'sometimes|string|max:255',
            'name_ar' => 'nullable|string|max:255',
            'symbol' => 'nullable|string|max:10',
            'decimal_places' => 'sometimes|integer|min:0|max:4',
            'rate' => 'sometimes|numeric|gt:0',
            'is_active' => 'sometimes|boolean',
        ];
    }
}
