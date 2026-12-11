<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Reports\CommerceOverview;
use App\Http\Controllers\Controller;
use App\Models\Store;
use App\Support\StaffDashboard;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class CommerceOverviewController extends Controller
{
    #[OA\Get(path: '/api/admin/overview', summary: 'Get the platform or store dashboard with bounded periods', security: [['Bearer' => []]], tags: ['Stores'])]
    #[OA\Parameter(name: 'store_slug', in: 'query', description: 'Omit for the owner platform or the manager’s own store', schema: new OA\Schema(type: 'string'))]
    #[OA\Parameter(name: 'branch_slug', in: 'query', description: 'Branch within a selected store. Omit for all branches.', schema: new OA\Schema(type: 'string'))]
    #[OA\Parameter(name: 'period', in: 'query', schema: new OA\Schema(type: 'string', enum: ['today', '7d', '30d'], default: '7d'))]
    #[OA\Parameter(name: 'currency', in: 'query', schema: new OA\Schema(type: 'string', enum: ['USD', 'SYP'], default: 'USD'))]
    #[OA\Response(response: 200, description: 'Authorized metrics, comparative windows, daily data and recent activity', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedAdminCommerceOverviewInvoke'))]
    #[OA\Response(response: 403, description: 'Role or store is outside the user’s scope')]
    #[OA\Response(response: 404, description: 'Store or branch not found')]
    #[OA\Response(response: 422, description: 'Invalid period, currency or scope')]
    public function __invoke(Request $request, CommerceOverview $overview)
    {
        $user = $request->user();
        $workspace = StaffDashboard::for($user);
        abort_unless(in_array($workspace, ['owner', 'manager'], true), 403);
        $filters = $request->validate([
            'store_slug' => ['sometimes', 'required', 'string', 'alpha_dash:ascii', 'max:100'],
            'branch_slug' => ['sometimes', 'required', 'string', 'alpha_dash:ascii', 'max:100'],
            'period' => ['sometimes', 'in:today,7d,30d'],
            'currency' => ['sometimes', 'in:USD,SYP'],
        ]);

        $storeSlug = $filters['store_slug'] ?? null;
        $store = $workspace === 'manager' ? $user->store : null;
        if ($workspace === 'manager') {
            abort_if($storeSlug !== null && $store->slug !== $storeSlug, 403);
        } elseif ($storeSlug !== null) {
            $store = Store::where('slug', $storeSlug)->firstOrFail();
        }

        $branch = null;
        if (isset($filters['branch_slug'])) {
            abort_if($store === null, 422, 'Choose a store before selecting a branch.');
            $branch = $store->branches()->where('slug', $filters['branch_slug'])->firstOrFail();
        }

        return response()->json($overview->read(
            $store, $branch, $filters['period'] ?? '7d', $filters['currency'] ?? 'USD',
            $workspace === 'owner' || $user->can('view saleOrder'),
            $workspace === 'owner' || $user->can('view payment'),
        ));
    }
}
