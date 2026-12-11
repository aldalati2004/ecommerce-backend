<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Orders\ManageOrderReturns;
use App\Domain\Orders\UpdateOrderShipment;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use OpenApi\Attributes as OA;

class FulfillmentController extends Controller
{
    #[OA\Patch(path: '/api/saleOrder/{id}/shipment', summary: 'Update the shipment and tracking details', operationId: 'updateOrderShipment', security: [['Bearer' => []]], tags: ['Admin - Fulfillment'],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(required: ['status'], properties: [
            new OA\Property(property: 'status', type: 'string', enum: ['ready', 'shipped', 'out_for_delivery', 'delivered']),
            new OA\Property(property: 'carrier', type: 'string', example: 'Local delivery'),
            new OA\Property(property: 'tracking_number', type: 'string', example: 'SHIP-1042'),
            new OA\Property(property: 'estimated_delivery_date', type: 'string', format: 'date'),
        ])),
    )]
    #[OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 200, description: 'Updated shipment', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedAdminFulfillmentShipment'))]
    #[OA\Response(response: 403, description: 'Requires update saleOrder in the selected store')]
    #[OA\Response(response: 422, description: 'Transition rejected or tracking details missing')]
    public function shipment(Request $request, int $id, UpdateOrderShipment $shipments)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['ready', 'shipped', 'out_for_delivery', 'delivered'])],
            'carrier' => ['nullable', 'string', 'max:100'],
            'tracking_number' => ['nullable', 'string', 'max:100'],
            'estimated_delivery_date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        return response()->json($shipments->update($id, $data, $request->user()->id));
    }

    #[OA\Patch(path: '/api/saleOrder/{id}/returns/{returnId}', summary: 'Review, receive, or record a completed refund', operationId: 'updateOrderReturn', security: [['Bearer' => []]], tags: ['Admin - Fulfillment'],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(required: ['status'], properties: [
            new OA\Property(property: 'status', type: 'string', enum: ['approved', 'rejected', 'received', 'refunded']),
            new OA\Property(property: 'review_note', type: 'string', description: 'Required when rejecting'),
            new OA\Property(property: 'restock', type: 'boolean', description: 'Required when receiving; true for resellable items'),
            new OA\Property(property: 'refund_reference', type: 'string', description: 'Required when recording an external refund', example: 'REFUND-1042'),
            new OA\Property(property: 'amount', type: 'string', description: 'Actual amount that was refunded', example: '42.50'),
            new OA\Property(property: 'currency_code', type: 'string', example: 'USD'),
        ])),
    )]
    #[OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))]
    #[OA\Parameter(name: 'returnId', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 200, description: 'Updated return', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedAdminFulfillmentUpdateReturn'))]
    #[OA\Response(response: 403, description: 'Requires update saleOrder in the selected store')]
    #[OA\Response(response: 422, description: 'Transition rejected or refund information does not match')]
    public function updateReturn(Request $request, int $id, int $returnId, ManageOrderReturns $returns)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['approved', 'rejected', 'received', 'refunded'])],
            'review_note' => ['required_if:status,rejected', 'nullable', 'string', 'max:500'],
            'restock' => ['exclude_unless:status,received', 'required', 'boolean'],
            'amount' => ['exclude_unless:status,refunded', 'required', 'string', 'regex:/\A\d{1,12}(?:\.\d{1,4})?\z/'],
            'currency_code' => ['exclude_unless:status,refunded', 'required', 'string', 'regex:/\A[A-Z]{3}\z/'],
            'refund_reference' => ['exclude_unless:status,refunded', 'required', 'string', 'max:100'],
        ]);

        return $returns->update($id, $returnId, $data, $request->user()->id);
    }
}
