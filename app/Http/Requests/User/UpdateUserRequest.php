<?php

namespace App\Http\Requests\User;

use App\Domain\Customers\AccountIdentity;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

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
        AccountIdentity::normalizeInput($this, 'email', 'phone');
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
                AccountIdentity::unique('email', $target),
            ],
            'phone' => ['sometimes', 'bail', 'required', 'string', AccountIdentity::unique('phone', $target)],
            'password' => 'sometimes|string|min:8|confirmed',
            'current_password' => 'sometimes|required|string',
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
