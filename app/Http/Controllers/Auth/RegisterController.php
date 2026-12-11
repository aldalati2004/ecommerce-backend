<?php

namespace App\Http\Controllers\Auth;

use App\Domain\Customers\RegisterCustomer;
use App\Domain\Customers\VerifyCustomerEmail;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use Illuminate\Validation\ValidationException;
use OpenApi\Attributes as OA;

class RegisterController extends Controller
{
    #[OA\Post(
        path: '/api/reg',
        description: 'Register a customer and start email verification. Verify the emailed code with POST /api/email/verify before signing in.',
        summary: 'Register',
        tags: ['Auth'],
    )]
    #[OA\RequestBody(
        content: new OA\MediaType(
            mediaType: 'application/json',
            schema: new OA\Schema(
                required: ['f_name', 'l_name', 'email', 'phone', 'password', 'password_confirmation'],
                properties: [
                    new OA\Property(property: 'f_name', type: 'string', example: 'Moh'),
                    new OA\Property(property: 'l_name', type: 'string', example: 'User'),
                    new OA\Property(property: 'email', description: 'Trimmed and lowercased before checking uniqueness.', type: 'string', format: 'email', example: 'user@example.com'),
                    new OA\Property(property: 'phone', description: 'Valid Syrian local number or international number with country code. Stored in E.164 and must be unique.', type: 'string', example: '+963944567890'),
                    new OA\Property(property: 'phone_code', description: 'Six-digit SMS code when registration phone verification is enabled', type: 'string', minLength: 6, maxLength: 6),
                    new OA\Property(property: 'password', type: 'string', format: 'password', example: 'secret123'),
                    new OA\Property(property: 'password_confirmation', type: 'string', format: 'password', example: 'secret123'),
                ]
            )
        )
    )]
    #[OA\Response(response: 201, description: 'Account created. Verify the email before signing in.', content: new OA\JsonContent(
        required: ['message', 'email_verification_required', 'verification_code_sent'],
        properties: [
            new OA\Property(property: 'message', type: 'string'),
            new OA\Property(property: 'email_verification_required', type: 'boolean', enum: [true]),
            new OA\Property(property: 'verification_code_sent', type: 'boolean'),
        ],
    ))]
    #[OA\Response(response: 422, description: 'Validation error')]
    #[OA\Response(response: 429, description: 'Too many registration requests')]
    #[OA\Response(response: 500, description: 'Account could not be created')]
    public function register(RegisterRequest $request, RegisterCustomer $customers, VerifyCustomerEmail $verification)
    {
        try {
            $user = $customers->register($request->validated());
        } catch (ValidationException $error) {
            throw $error;
        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'message' => 'حدث خطأ أثناء إنشاء الحساب',
            ], 500);
        }

        $sent = $verification->send($user->email);

        return response()->json([
            'message' => __($sent ? 'email_verification.sent' : 'email_verification.delivery_unavailable'),
            'email_verification_required' => true,
            'verification_code_sent' => $sent,
        ], 201);
    }
}
