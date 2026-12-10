<?php

namespace App\Http\Requests\Admin\Currency;

use App\Support\StoreContext;
use Illuminate\Foundation\Http\FormRequest;

class StoreCurrencyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'size:3', StoreContext::unique('currencies', 'code')],
            'name' => 'required|string|max:255',
            'name_ar' => 'nullable|string|max:255',
            'symbol' => 'nullable|string|max:10',
            'decimal_places' => 'nullable|integer|min:0|max:4',
            'rate' => 'required|numeric|gt:0',
            'is_active' => 'nullable|boolean',
        ];
    }
}
