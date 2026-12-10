<?php

namespace App\Http\Requests\Specification;

use App\Support\StoreContext;
use Illuminate\Foundation\Http\FormRequest;

class StoreSpecificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:255',
                StoreContext::unique('specifications', 'name')
                    ->whereNull('deleted_at'),
            ],
        ];
    }
}
