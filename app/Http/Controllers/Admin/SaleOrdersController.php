<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Orders\CancelOrder;
use App\Domain\Reports\ReportBound;
use App\Http\Controllers\Controller;
use App\Models\SaleOrders;
use Illuminate\Validation\ValidationException;
use OpenApi\Attributes as OA;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class SaleOrdersController extends Controller
{
    #[OA\Get(
        path: '/api/saleOrder',
        description: 'List all orders',
        summary: 'List all orders',
        security: [['Bearer' => []]],
        tags: ['Admin - Orders'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(ref: '#/components/parameters/page')]
    #[OA\Parameter(name: 'filter[fulfillment]', in: 'query', schema: new OA\Schema(type: 'string', enum: ['paid_to_prepare']))]
    #[OA\Response(response: 200, description: 'Success', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedAdminSaleOrdersIndex'))]
    public function index()
    {
        $saleOrder = QueryBuilder::for(SaleOrders::query()->with([
            'user',
            'shippingMethod',
            'shipment',
        ]))
            ->allowedFilters(
                AllowedFilter::exact('user_id'),
                AllowedFilter::exact('address_id'),
                AllowedFilter::exact('shipping_method_id'),

                AllowedFilter::exact('status'),
                AllowedFilter::callback('created_from', fn ($query, $value) => ReportBound::apply($query, 'created_at', '>=', $value)),
                AllowedFilter::callback('created_to', fn ($query, $value) => ReportBound::apply($query, 'created_at', '<', $value)),
                AllowedFilter::callback('fulfillment', function ($query, $stage) {
                    if ($stage !== 'paid_to_prepare') {
                        throw ValidationException::withMessages(['fulfillment' => 'Select a valid fulfillment filter.']);
                    }
                    $query->where('status', 'paid')
                        ->where(fn ($orders) => $orders->whereDoesntHave('shipment')
                            ->orWhereHas('shipment', fn ($shipment) => $shipment->where('status', 'ready')));
                }),

                AllowedFilter::callback('search', function ($query, $value) {
                    $value = implode(',', (array) $value);
                    $query->where(function ($q) use ($value) {
                        $q->whereHas('user', function ($userQuery) use ($value) {
                            $userQuery->whereLike('f_name', "%{$value}%")
                                ->orWhereLike('l_name', "%{$value}%")
                                ->orWhereLike('email', "%{$value}%");
                        });
                        if (filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) !== false) {
                            $q->orWhere('id', $value);
                        }
                    });
                }),
            )->allowedSorts('user_id', 'status', 'shipping_method_id', 'address_id', 'created_at')
            ->defaultSort('-created_at')
            ->paginate(10)
            ->appends(request()->query());

        return response()->json($saleOrder->through(fn (SaleOrders $order) => $order->withHistoricalAddress()), 200);
    }

    #[OA\Get(
        path: '/api/saleOrder/{id}',
        description: 'Get order',
        summary: 'Get order',
        security: [['Bearer' => []]],
        tags: ['Admin - Orders'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 1)]
    #[OA\Response(response: 200, description: 'Success', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedAdminSaleOrdersShow'))]
    #[OA\Response(response: 404, description: 'Not found')]
    public function show(int $id)
    {
        $saleOrder = SaleOrders::with(['shipment', 'returns', 'sale_order_items', 'payment', 'invoice', 'user:id,f_name,l_name', 'shippingMethod'])->findOrFail($id);
        $saleOrder->setAttribute('shipment_status', $saleOrder->shipmentStatus());
        $saleOrder->setAttribute('can_ship', $saleOrder->canShip());
        $saleOrder->setAttribute('can_cancel', $saleOrder->canCancel());

        return response()->json($saleOrder->withHistoricalAddress(), 200);
    }

    #[OA\Patch(
        path: '/api/saleOrder/{order_id}/cancel',
        description: 'Cancel an order',
        summary: 'Cancel order',
        security: [['Bearer' => []]],
        tags: ['Admin - Orders'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(name: 'order_id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 1)]
    #[OA\Response(response: 200, description: 'Order cancelled', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedAdminSaleOrdersCancelOrder'))]
    #[OA\Response(response: 403, description: 'Forbidden')]
    #[OA\Response(response: 404, description: 'Not found')]
    #[OA\Response(response: 422, description: 'Cancellation is unavailable or required inventory is missing. No changes are committed.', content: new OA\JsonContent(ref: '#/components/schemas/OrderCancellationValidation'))]
    public function Cancel_Order(int $order_id, CancelOrder $cancellation)
    {
        return response()->json([
            'message' => 'Order has been cancelled successfully.',
            'order' => $cancellation->cancel($order_id),
        ]);
    }
}
