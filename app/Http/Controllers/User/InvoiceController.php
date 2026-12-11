<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Invoices;
use Illuminate\Support\Facades\Auth;
use OpenApi\Attributes as OA;

class InvoiceController extends Controller
{
    #[OA\Get(
        path: '/api/invoices',
        description: 'List my invoices for collected payments.',
        summary: 'List my invoices',
        security: [['Bearer' => []]],
        tags: ['User - Invoices'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Response(response: 200, description: 'Success', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedUserInvoiceIndex'))]
    public function index()
    {
        $invoices = Invoices::visibleToCustomer()
            ->whereHas('saleOrder', fn ($query) => $query->where('user_id', Auth::id()))
            ->get();

        return response()->json($invoices, 200);
    }

    #[OA\Get(
        path: '/api/invoices/{id}',
        description: 'Get a collected invoice with the order shipping address when available.',
        summary: 'Get my invoice',
        security: [['Bearer' => []]],
        tags: ['User - Invoices'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 1)]
    #[OA\Response(response: 200, description: 'Success', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedUserInvoiceShow'))]
    #[OA\Response(response: 404, description: 'Not found')]
    public function show(int $id)
    {

        $invoice = Invoices::visibleToCustomer()
            ->whereHas('saleOrder', fn ($query) => $query->where('user_id', Auth::id()))
            ->with('saleOrder')
            ->findOrFail($id);
        $invoice->saleOrder?->withHistoricalAddress();

        return response()->json($invoice, 200);
    }
}
