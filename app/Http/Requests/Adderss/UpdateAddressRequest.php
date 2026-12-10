<?php

namespace App\Http\Requests\Adderss;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAddressRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {

        return [
            'address_line' => 'sometimes|string|max:255|nullable',
            'city' => 'sometimes|string',
            'country' => 'sometimes|string',
            'postal_code' => 'sometimes|string',
        ];
    }
}
