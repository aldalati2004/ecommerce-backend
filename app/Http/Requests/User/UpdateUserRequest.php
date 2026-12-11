<?php

namespace App\Http\Requests\User;

use App\Domain\Customers\CustomerEmail;
use App\Domain\Customers\CustomerPhone;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (($email = CustomerEmail::normalize($this->input('email'))) !== null) {
            $this->merge(['email' => $email]);
        }
        if (($phone = CustomerPhone::normalize($this->input('phone'))) !== null) {
            $this->merge(['phone' => $phone]);
        }
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        $target = $this->route('id') ?? $this->user()?->id;

        return [
            'f_name' => 'sometimes|string|max:50',
            'l_name' => 'sometimes|string|max:50',
            'email' => [
                'sometimes',
                'bail',
                'required',
                'email',
                'max:255',
                function ($attribute, $value, $fail) use ($target) {
                    if (User::withTrashed()->whereKeyNot($target)->whereRaw('LOWER(email) = ?', [$value])->exists()) {
                        $fail(__('validation.unique', ['attribute' => 'email']));
                    }
                },
            ],
            'phone' => ['sometimes', 'bail', 'required', 'string', function ($attribute, $value, $fail) {
                if (CustomerPhone::normalize($value) !== $value) {
                    $fail(__('customer_auth.invalid_phone'));
                }
            }, Rule::unique('users', 'phone')->ignore($target)],
            'password' => 'sometimes|string|min:8|confirmed',
        ];
    }

    public function messages(): array
    {
        return [
            'phone.required' => __('customer_auth.phone_required'),
            'phone.unique' => __('customer_auth.phone_in_use'),
        ];
    }
}
