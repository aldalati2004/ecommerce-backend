<?php

namespace App\Http\Controllers\Auth;

use App\Domain\Customers\CustomerPhone;
use App\Domain\Customers\AccountIdentity;
use App\Domain\Customers\VerifyRegistrationPhone;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Validation\ValidationException;
use OpenApi\Attributes as OA;

final class RegistrationPhoneController extends Controller
{
    #[OA\Get(path: '/api/registration/phone', summary: 'Check if SMS confirmation is required for customer registration', tags: ['Auth'])]
    #[OA\Response(response: 200, description: 'Current registration phone verification requirement', content: new OA\JsonContent(
        required: ['verification_required'],
        properties: [new OA\Property(property: 'verification_required', type: 'boolean')],
    ))]
    public function status(VerifyRegistrationPhone $verification)
    {
        return response()->json(['verification_required' => $verification->required()]);
    }

    #[OA\Post(path: '/api/registration/phone/code', summary: 'Request a phone verification SMS for customer registration', tags: ['Auth'],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(required: ['phone', 'email'], properties: [
            new OA\Property(property: 'phone', type: 'string', example: '+963944567890'),
            new OA\Property(property: 'email', type: 'string', format: 'email'),
        ])))]
    #[OA\Response(response: 202, description: 'Request accepted', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedMessage'))]
    #[OA\Response(response: 422, description: 'Invalid email or phone')]
    #[OA\Response(response: 429, description: 'Too many requests')]
    #[OA\Response(response: 503, description: 'SMS delivery unavailable')]
    public function send(Request $request, VerifyRegistrationPhone $verification)
    {
        AccountIdentity::normalizeInput($request, 'email', 'phone');
        $web = $request->routeIs('shop.*');
        if ($web) {
            App::setLocale('ar');
        }

        $data = $request->validate(['phone' => 'required|string|max:40', 'email' => 'required|string|email|max:255']);
        $phone = CustomerPhone::normalize($data['phone']);
        if ($phone === null) {
            throw ValidationException::withMessages(['phone' => __('customer_auth.invalid_phone')]);
        }

        $sent = $verification->send($phone, $data['email']);
        $message = __($sent ? 'customer_auth.sms_requested' : 'customer_auth.sms_unavailable');
        if ($web) {
            return back()->withInput($request->only(['phone', 'email', 'f_name', 'l_name']))
                ->with('verification_status', $message);
        }

        return response()->json(['message' => $message], $sent ? 202 : 503);
    }
}
