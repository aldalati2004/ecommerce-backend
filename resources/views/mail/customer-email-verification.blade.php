{{ __('email_verification.code_label') }}

{{ $code }}

{{ __('email_verification.copy_exactly') }}
{{ __('email_verification.expires', ['minutes' => $minutes]) }}
