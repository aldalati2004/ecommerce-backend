<?php

namespace App\Http\Controllers\Auth;

use App\Domain\Customers\CustomerCode;
use App\Domain\Customers\AccountIdentity;
use App\Domain\Customers\ResetCustomerPassword;
use App\Domain\Customers\VerifyCustomerEmail;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use OpenApi\Attributes as OA;
use function Illuminate\Support\defer;

final class CustomerPasswordResetController extends Controller
{
    #[OA\Post(path: '/api/password/forgot', summary: 'Request a customer password reset code', tags: ['Auth'],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(required: ['email'], properties: [
            new OA\Property(property: 'email', type: 'string', format: 'email'),
        ])))]
    #[OA\Response(response: 202, description: 'Generic response for any valid email address', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedMessage'))]
    #[OA\Response(response: 503, description: 'Email delivery unavailable')]
    public function send(Request $request, VerifyCustomerEmail $mail, ResetCustomerPassword $reset): JsonResponse
    {
        AccountIdentity::normalizeInput($request, 'email');
        $validated = $request->validate(['email' => 'required|string|email|max:255']);
        if (! $mail->deliveryAvailable()) {
            return response()->json(['message' => __('customer_auth.reset_unavailable')], 503);
        }

        defer(fn () => $reset->send($validated['email']));

        return response()->json(['message' => __('customer_auth.reset_requested')], 202);
    }

    #[OA\Post(path: '/api/password/reset', summary: 'Reset a customer password using the emailed code', tags: ['Auth'],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(required: ['email', 'code', 'password', 'password_confirmation'], properties: [
            new OA\Property(property: 'email', type: 'string', format: 'email'),
            new OA\Property(property: 'code', type: 'string', pattern: '^'.CustomerCode::FORMAT.'$', minLength: 12, maxLength: 12),
            new OA\Property(property: 'password', type: 'string', format: 'password', minLength: 8),
            new OA\Property(property: 'password_confirmation', type: 'string', format: 'password'),
        ])))]
    #[OA\Response(response: 200, description: 'Password changed. Existing tokens and sessions are invalidated.', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedMessage'))]
    #[OA\Response(response: 422, description: 'Invalid input or invalid, expended, or expired code')]
    public function update(Request $request, ResetCustomerPassword $reset): JsonResponse
    {
        AccountIdentity::normalizeInput($request, 'email');
        $validated = $request->validate([
            'email' => 'required|string|email|max:255',
            'code' => ['bail', 'required', 'string', 'regex:/\A'.CustomerCode::FORMAT.'\z/'],
            'password' => ['bail', 'required', 'string', 'min:8', 'confirmed', function ($attribute, $value, $fail) {
                if (strlen($value) > 72 || str_contains($value, "\0")) {
                    $fail(__('customer_auth.invalid_password'));
                }
            }],
        ], ['code.regex' => __('customer_auth.invalid_reset_code')]);

        if (! $reset->reset($validated['email'], $validated['code'], $validated['password'])) {
            throw ValidationException::withMessages(['code' => __('customer_auth.invalid_reset_code')]);
        }

        return response()->json(['message' => __('customer_auth.password_reset')]);
    }
}
