<?php

namespace App\Http\Requests\Auth;

use App\Domain\Customers\CustomerEmail;
use App\Domain\Customers\CustomerPhone;
use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (($email = CustomerEmail::normalize($this->input('email'))) !== null) {
            $this->merge(['email' => $email]);
        }
        if ($phone = CustomerPhone::normalize($this->input('phone'))) {
            $this->merge(['phone' => $phone]);
        }
    }

    public function rules(): array
    {
        return [
            'email' => 'required_without:phone|nullable|email|max:255',
            'phone' => ['bail', 'nullable', 'prohibits:email', 'string', function ($attribute, $value, $fail) {
                if (CustomerPhone::normalize($value) !== $value) {
                    $fail(__('customer_auth.invalid_phone'));
                }
            }],
            'password' => 'required|string|min:8',
            'audience' => 'sometimes|in:customer,store_manager,super_admin,workspace',
        ];
    }

    public function messages()
    {
        return [
            'email.required_without' => __('customer_auth.login_identifier_required'),
            'phone.prohibits' => __('customer_auth.login_identifier_required'),
            'phone.string' => __('customer_auth.invalid_phone'),
            'password.required' => 'password is required',
            'email.email' => 'Email must be a valid email address',

        ];
    }
}
