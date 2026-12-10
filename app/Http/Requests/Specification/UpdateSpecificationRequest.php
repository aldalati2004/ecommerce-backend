<?php

namespace App\Http\Requests\Specification;

use App\Support\StoreContext;
use Illuminate\Foundation\Http\FormRequest;

class UpdateSpecificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('id');

        return [
            'name' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                StoreContext::unique('specifications', 'name')
                    ->whereNull('deleted_at')
                    ->ignore($id),
            ],

        ];
    }
}
