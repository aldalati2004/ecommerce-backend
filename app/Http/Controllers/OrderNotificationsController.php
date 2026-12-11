<?php

namespace App\Http\Controllers;

use App\Models\OrderNotification;
use App\Support\BranchStaff;
use App\Support\StoreContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class OrderNotificationsController extends Controller
{
    #[OA\Get(path: '/api/notifications', summary: 'List notifications and unread count for the selected branch', operationId: 'listOrderNotifications', security: [['Bearer' => []]], tags: ['Notifications'])]
    #[OA\Parameter(ref: '#/components/parameters/page')]
    #[OA\Parameter(name: 'scope', in: 'query', description: 'The platform value is restricted to the owner and lists their own staff notifications across stores.', schema: new OA\Schema(type: 'string', enum: ['platform']))]
    #[OA\Response(response: 200, description: 'Paginated notifications belonging to the signed-in account', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedStorefrontOrderNotificationsIndex'))]
    public function index(Request $request)
    {
        $notifications = $this->inbox($request);
        $unread = (clone $notifications)->whereNull('read_at')->count();

        $page = $notifications->latest('id')->paginate(15)->through(function (OrderNotification $notification) {
            $key = 'notifications.'.$notification->type;
            $values = ['order' => $notification->sale_order_id];

            return [
                'id' => $notification->id,
                'type' => $notification->type,
                'title' => __($key.'.title', $values),
                'message' => __($key.'.message', $values),
                'order_id' => $notification->sale_order_id,
                'payment_id' => $notification->payment_id,
                'read_at' => $notification->read_at,
                'created_at' => $notification->created_at,
            ];
        });

        return response()->json([
            'data' => $page->items(),
            'unread_count' => $unread,
            'current_page' => $page->currentPage(),
            'last_page' => $page->lastPage(),
        ])->header('Cache-Control', 'private, no-store');
    }

    #[OA\Patch(path: '/api/notifications/{id}/read', summary: 'Mark one of my notifications as read', operationId: 'readOrderNotification', security: [['Bearer' => []]], tags: ['Notifications'])]
    #[OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 204, description: 'Marked as read')]
    #[OA\Response(response: 404, description: 'Notification is outside this account or branch')]
    public function read(Request $request, int $id)
    {
        $notification = $this->inbox($request)->findOrFail($id);
        OrderNotification::whereKey($notification->id)->whereNull('read_at')->update(['read_at' => now()]);

        return response()->noContent();
    }

    #[OA\Patch(path: '/api/notifications/read-all', summary: 'Mark all my notifications in this branch as read', operationId: 'readAllOrderNotifications', security: [['Bearer' => []]], tags: ['Notifications'])]
    #[OA\Response(response: 204, description: 'Marked as read')]
    public function readAll(Request $request)
    {
        $this->inbox($request)->whereNull('read_at')->update(['read_at' => now()]);

        return response()->noContent();
    }

    private function inbox(Request $request): Builder
    {
        $user = $request->user();
        if ($request->query('scope') === 'platform') {
            abort_unless($user->hasRole('super_admin'), 403);

            return OrderNotification::where('user_id', $user->id)->where('audience', 'staff');
        }
        $store = StoreContext::current();
        $branch = StoreContext::branch();
        $staff = $user->hasRole('super_admin')
            || ($user->hasRole('admin') && (int) $store->manager_id === $user->id && (int) $user->store_id === $store->id)
            || (BranchStaff::roleOf($user) && (int) $user->store_id === $store->id && (int) $user->branch_id === $branch->id);
        abort_if(! $staff && $user->hasAnyRole(['admin', ...BranchStaff::ROLES]), 403);

        return OrderNotification::where('user_id', $user->id)
            ->where('audience', $staff ? 'staff' : 'customer')
            ->where('store_id', $store->id)
            ->where('branch_id', $branch->id);
    }
}
