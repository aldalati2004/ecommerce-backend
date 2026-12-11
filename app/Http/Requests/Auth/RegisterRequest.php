<?php

namespace App\Http\Requests\Auth;

use App\Domain\Customers\CustomerEmail;
use App\Domain\Customers\CustomerPhone;
use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $email = $this->input('email');
        $phone = $this->input('phone');
        $this->merge([
            'email' => CustomerEmail::normalize($email) ?? $email,
            'phone' => CustomerPhone::normalize($phone) ?? $phone,
        ]);
    }

    public function rules(): array
    {
        return [
            'f_name' => 'required|string|max:50',
            'l_name' => 'required|string|max:50',
            'email' => 'required|email|max:255|unique:users,email',
            'phone' => ['bail', 'required', 'string', 'regex:/\A\+[1-9][0-9]{5,14}\z/', function ($attribute, $value, $fail) {
                if (CustomerPhone::normalize($value) !== $value) {
                    $fail(__('customer_auth.invalid_phone'));
                }
            }, 'unique:users,phone'],
            'phone_code' => [config('services.vonage.verify_customer_phone') ? 'required' : 'nullable', 'string', 'regex:/\A[0-9]{6}\z/'],
            'password' => 'required|string|min:8|confirmed',
        ];
    }

    public function messages()
    {
        return [
            'f_name.required' => 'f_name is required',
            'l_name.required' => 'l_name is required',
            'email.required' => 'Email is required',
            'email.email' => 'Email must be a valid email address',
            'email.unique' => 'Email already exists',
            'phone.required' => __('customer_auth.phone_required'),
            'phone.regex' => __('customer_auth.invalid_phone'),
            'phone.unique' => __('customer_auth.phone_in_use'),
            'phone_code.required' => __('customer_auth.sms_code_required'),
            'phone_code.regex' => __('customer_auth.invalid_sms_code'),
            'password.required' => 'Password is required',

            'password.min' => 'Password must be at least 8 characters',

        ];
    }
}
