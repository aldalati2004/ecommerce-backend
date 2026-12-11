<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\StaffDashboard;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class ManagerSessionController extends Controller
{
    #[OA\Get(path: '/api/admin/manager-session', summary: 'Get the store manager session and its branch scope', security: [['Bearer' => []]], tags: ['Stores'])]
    #[OA\Response(response: 200, description: 'Store manager identity, permissions, store and branches', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedAdminManagerSessionInvoke'))]
    #[OA\Response(response: 401, description: 'Unauthenticated')]
    #[OA\Response(response: 403, description: 'Requires the assigned store manager')]
    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless(StaffDashboard::for($user) === 'manager', 403);

        $store = $user->store;

        return response()->json([
            'user' => $user->only(['id', 'f_name', 'l_name', 'email']),
            'role' => 'admin',
            'visa_sandbox' => app()->environment('local', 'testing'),
            'permissions' => $user->getAllPermissions()->pluck('name')->values(),
            'store' => $store->only(['id', 'name', 'slug']),
            'branches' => $store->branches()->orderBy('id')->get(['id', 'name', 'slug']),
        ]);
    }
}
