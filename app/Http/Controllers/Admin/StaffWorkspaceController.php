<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\BranchStaff;
use App\Support\StaffDashboard;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class StaffWorkspaceController extends Controller
{
    #[OA\Get(path: '/api/admin/staff-workspace', summary: 'Get the assigned branch and allowed operations for a branch employee', security: [['Bearer' => []]], tags: ['Stores'])]
    #[OA\Response(response: 200, description: 'Identity, role, assigned store, branch, and permissions', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedAdminStaffWorkspaceInvoke'))]
    #[OA\Response(response: 403, description: 'Requires an assigned branch role')]
    public function __invoke(Request $request)
    {
        $user = $request->user();
        $workspace = StaffDashboard::for($user);
        abort_unless(in_array($workspace, BranchStaff::DASHBOARDS, true), 403);
        $role = BranchStaff::roleOf($user);
        $store = $user->store;

        return [
            'user' => $user->only(['id', 'f_name', 'l_name', 'email']),
            'workspace' => $workspace,
            'role' => $role,
            'permissions' => $user->getAllPermissions()->pluck('name')->intersect(BranchStaff::PERMISSIONS[$role])->values(),
            'store' => $store->only(['id', 'name', 'slug']),
            'branches' => $store->branches()->whereKey($user->branch_id)->get(['id', 'name', 'slug']),
        ];
    }
}
