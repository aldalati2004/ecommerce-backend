<?php

namespace App\Http\Controllers\User;

use App\Domain\Customers\UpdateAccount;
use App\Domain\Customers\VerifyCustomerEmail;
use App\Http\Controllers\Controller;
use App\Http\Requests\User\UpdateUserRequest;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class UserController extends Controller
{
    #[OA\Get(
        path: '/api/userme',
        description: 'Get current user profile',
        summary: 'Get current user profile',
        security: [['Bearer' => []]],
        tags: ['User - Profile'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Response(response: 200, description: 'Success', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedUserUserShow'))]
    #[OA\Response(response: 401, description: 'Authentication required')]
    #[OA\Response(response: 403, description: 'Email confirmation required or account is outside the permitted scope')]
    public function show(Request $request)
    {

        $user = $request->user();

        return response()->json($user, 200);
    }

    #[OA\Put(
        path: '/api/userme',
        description: 'Update current user profile',
        summary: 'Update current user profile',
        security: [['Bearer' => []]],
        tags: ['User - Profile'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\RequestBody(
        content: new OA\MediaType(
            mediaType: 'application/json',
            schema: new OA\Schema(type: 'object', properties: [
                new OA\Property(property: 'f_name', type: 'string', maxLength: 50),
                new OA\Property(property: 'l_name', type: 'string', maxLength: 50),
                new OA\Property(property: 'email', type: 'string', format: 'email', maxLength: 255),
                new OA\Property(property: 'phone', description: 'Optional. A valid Syrian local or international number, saved in E.164 and unique per account.', type: 'string', example: '0944 123 456'),
                new OA\Property(property: 'password', type: 'string', format: 'password', minLength: 8),
                new OA\Property(property: 'password_confirmation', description: 'Required to match password when it is supplied.', type: 'string', format: 'password'),
                new OA\Property(property: 'current_password', description: 'Required when changing your password. The change invalidates existing tokens and sessions.', type: 'string', format: 'password'),
            ])
        )
    )]
    #[OA\Response(response: 200, description: 'Updated. Changing the email may require email confirmation again.', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedUserUserUpdate'))]
    #[OA\Response(response: 401, description: 'Authentication required')]
    #[OA\Response(response: 403, description: 'Email confirmation required or account is outside the permitted scope')]
    #[OA\Response(response: 422, description: 'Validation error')]
    public function update(UpdateUserRequest $request, VerifyCustomerEmail $verification, UpdateAccount $account)
    {
        $user = $request->user();
        $user = $account->update($user, $request->validated(), $user);

        if ($user->wasChanged('email') && $user->needsEmailVerification()) {
            $sent = $verification->send($user->email);

            return response()->json([
                'message' => __($sent ? 'email_verification.sent' : 'email_verification.delivery_unavailable'),
                'user' => $user,
                'email_verification_required' => true,
                'verification_code_sent' => $sent,
            ]);
        }

        return response()->json(['message' => 'تم تحديث المستخدم بنجاح', 'user' => $user], 200);
    }

    #[OA\Delete(
        path: '/api/userme',
        description: 'Delete current user account',
        summary: 'Delete current user account',
        security: [['Bearer' => []]],
        tags: ['User - Profile'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Response(response: 200, description: 'Deleted', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedMessage'))]
    #[OA\Response(response: 401, description: 'Authentication required')]
    #[OA\Response(response: 403, description: 'Account is outside the permitted scope or has administrative responsibilities')]
    public function destroy(Request $request)
    {
        $user = $request->user();
        abort_if($user->hasAnyRole(['admin', 'super_admin']), 403, 'Transfer your administrative responsibilities before deleting this account.');
        $user->delete();

        return response()->json(['message' => 'تم حذف المستخدم بنجاح'], 200);
    }
}
