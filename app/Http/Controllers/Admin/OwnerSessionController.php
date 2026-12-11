<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class OwnerSessionController extends Controller
{
    #[OA\Get(path: '/api/admin/owner-session', summary: 'Get the super administrator session', security: [['Bearer' => []]], tags: ['Stores'])]
    #[OA\Response(response: 200, description: 'Super administrator identity', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedAdminOwnerSessionInvoke'))]
    #[OA\Response(response: 401, description: 'Unauthenticated')]
    #[OA\Response(response: 403, description: 'Requires the super administrator')]
    public function __invoke(Request $request): JsonResponse
    {
        return response()->json([
            'user' => $request->user()->only(['id', 'f_name', 'l_name', 'email']),
            'role' => 'super_admin',
            'visa_sandbox' => app()->environment('local', 'testing'),
        ]);
    }
}
