<?php

namespace App\Http\Requests\Adderss;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreAddressRequest extends FormRequest
{
    
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'user_id'=>['sometimes,integer,exists:users,id'],
            'address_line'=>'required|string|max:255',
            'city'=>'required|string',
            'country'=>'required|string',
            'postal_code'=>'required|string'
        ];
    }
}
