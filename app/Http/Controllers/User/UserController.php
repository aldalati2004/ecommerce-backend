<?php

namespace App\Http\Controllers\User;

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
    #[OA\Response(response: 200, description: 'Success')]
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
            schema: new OA\Schema(type: 'object')
        )
    )]
    #[OA\Response(response: 200, description: 'Success')]
    #[OA\Response(response: 404, description: 'Not found')]
    #[OA\Response(response: 422, description: 'Validation error')]
    public function update(UpdateUserRequest $request, VerifyCustomerEmail $verification)
    {
        $user = $request->user();
        $validate = $request->validated();
        $user->update($validate);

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
    #[OA\Response(response: 200, description: 'Deleted')]
    #[OA\Response(response: 404, description: 'Not found')]
    public function destroy(Request $request)
    {
        $user = $request->user();
        abort_if($user->hasAnyRole(['admin', 'super_admin']), 403, 'Transfer your administrative responsibilities before deleting this account.');
        $user->delete();

        return response()->json(['message' => 'تم حذف المستخدم بنجاح'], 200);
    }
}
