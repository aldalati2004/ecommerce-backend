<?php

namespace App\Http\Requests\User;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreUserRequest extends FormRequest
{

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'f_name' => 'required|string|max:50',
            'l_name' => 'required|string|max:50',
            'email' => 'required|email|unique:users,email',
            'phone' => ['nullable', 'string', 'regex:/^([0-9\s\-\+\(\)]*)$/', 'min:10'],
            'password' => 'required|string|min:8|confirmed',

        ];
    }
    public function messages(): array
    {
        return [
            'f_name.required' => 'f_name is required',
            'l_name.required' => 'l_name is required',
            'email.required' => 'Email is required',
            'email.email' => 'Email must be a valid email address',
            'email.unique' => 'Email already exists',
            'phone.required' => 'Phone number is required',
            'phone.numeric' => 'Phone number must be a valid number',
            'password.required' => 'Password is required',

            'password.min' =>   'Password must be at least 8 characters',
        ];
    }
}
