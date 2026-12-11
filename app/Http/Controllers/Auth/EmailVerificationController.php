<?php

namespace App\Http\Controllers\Auth;

use App\Domain\Customers\VerifyCustomerEmail;
use App\Domain\Customers\AccountIdentity;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use OpenApi\Attributes as OA;

class EmailVerificationController extends Controller
{
    public function show()
    {
        return view('shop.verify-email', [
            'codeLength' => VerifyCustomerEmail::CODE_LENGTH,
            'codeFormat' => VerifyCustomerEmail::CODE_FORMAT,
        ]);
    }

    #[OA\Post(path: '/api/email/verify', summary: 'Verify the email with the 12-character code', operationId: 'verifyCustomerEmail', tags: ['Auth'],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(required: ['email', 'code'], properties: [
            new OA\Property(property: 'email', type: 'string', format: 'email', example: 'buyer@example.com'),
            new OA\Property(property: 'code', description: 'Paste the case-sensitive code from the email. The code contains uppercase and lowercase letters, digits, and an underscore.', type: 'string', maxLength: VerifyCustomerEmail::CODE_LENGTH, minLength: VerifyCustomerEmail::CODE_LENGTH, pattern: '^'.VerifyCustomerEmail::CODE_FORMAT.'$', example: 'qF8_W1aN5o3X'),
        ])),
    )]
    #[OA\Response(response: 200, description: 'Email verified. Sign in to get a token.', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedMessage'))]
    #[OA\Response(response: 422, description: 'Invalid or expired code')]
    #[OA\Response(response: 429, description: 'Too many requests')]
    public function verify(Request $request, VerifyCustomerEmail $verification)
    {
        AccountIdentity::normalizeInput($request, 'email');
        $web = $request->routeIs('shop.*');
        if ($web) {
            App::setLocale('ar');
        }
        $data = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'code' => ['required', 'string', 'regex:/\A'.VerifyCustomerEmail::CODE_FORMAT.'\z/'],
        ]);
        $verification->verify($data['email'], $data['code']);

        if ($web) {
            $request->session()->forget('verification_email');

            return redirect()->route('shop.login')->with('verification_status', __('email_verification.verified'));
        }

        return response()->json(['message' => __('email_verification.verified')]);
    }

    #[OA\Post(path: '/api/email/resend', summary: 'Request a new email verification code', operationId: 'resendCustomerEmailCode', tags: ['Auth'],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(required: ['email'], properties: [
            new OA\Property(property: 'email', type: 'string', format: 'email', example: 'buyer@example.com'),
        ])),
    )]
    #[OA\Response(response: 200, description: 'Request accepted. Pending accounts can receive a new code at most once per minute.', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedMessage'))]
    #[OA\Response(response: 503, description: 'Email delivery is not configured')]
    #[OA\Response(response: 429, description: 'Too many requests')]
    public function resend(Request $request, VerifyCustomerEmail $verification)
    {
        AccountIdentity::normalizeInput($request, 'email');
        $web = $request->routeIs('shop.*');
        if ($web) {
            App::setLocale('ar');
        }
        $data = $request->validate(['email' => ['required', 'string', 'email', 'max:255']]);
        $available = $verification->deliveryAvailable();
        if ($available) {
            $verification->send($data['email']);
        }
        $message = __($available ? 'email_verification.resent' : 'email_verification.delivery_unavailable');

        if ($web) {
            return redirect()->route('shop.verify-email')->with([
                'verification_email' => $data['email'],
                'verification_status' => $message,
            ]);
        }

        return response()->json(['message' => $message], $available ? 200 : 503);
    }
}
