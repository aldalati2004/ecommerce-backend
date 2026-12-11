<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Invoices;
use OpenApi\Attributes as OA;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class InvoiceController extends Controller
{
    #[OA\Get(
        path: '/api/Admininvoices',
        description: 'Invoices in the selected branch. Cashiers can access their assigned branch.',
        summary: 'List branch invoices',
        security: [['Bearer' => []]],
        operationId: 'listBranchInvoices',
        tags: ['Admin - Invoices'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(ref: '#/components/parameters/page')]
    #[OA\Parameter(ref: '#/components/parameters/limit')]
    #[OA\Parameter(name: 'filter[sale_order_id]', in: 'query', required: false, schema: new OA\Schema(type: 'integer'), example: 1)]
    #[OA\Parameter(name: 'filter[invoice_number]', in: 'query', required: false, schema: new OA\Schema(type: 'string'), example: 'INV-00000000001')]
    #[OA\Parameter(name: 'filter[search]', in: 'query', required: false, schema: new OA\Schema(type: 'string'), example: 'INV')]
    #[OA\Parameter(name: 'sort', in: 'query', required: false, schema: new OA\Schema(type: 'string', enum: ['invoice_number', 'issued_at', '-invoice_number', '-issued_at']), example: '-invoice_number')]
    #[OA\Response(response: 200, description: 'Success', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedAdminInvoiceIndex'))]
    #[OA\Response(response: 403, description: 'Forbidden')]
    public function index()
    {
        $invoice = QueryBuilder::for(Invoices::query())
            ->allowedFilters(
                AllowedFilter::exact('sale_order_id'),
                AllowedFilter::exact('invoice_number'),
                AllowedFilter::exact('issued_at'),

                AllowedFilter::callback(
                    'search',
                    function ($query, $value) {
                        $search = '%'.strtolower(implode(',', (array) $value)).'%';
                        $query->where(function ($query) use ($search) {
                            $query->whereRaw('LOWER(invoice_number) LIKE ?', [$search])
                                ->orWhereRaw('LOWER(CAST(issued_at AS text)) LIKE ?', [$search]);
                        });
                    }
                )
            )->allowedSorts('invoice_number', 'issued_at')->defaultSort('-invoice_number')
            ->paginate(10)
            ->appends(request()->query());

        return response()->json($invoice, 200);
    }

    #[OA\Get(
        path: '/api/Admininvoices/{id}',
        description: 'Get invoice',
        summary: 'Get invoice',
        security: [['Bearer' => []]],
        operationId: 'getBranchInvoice',
        tags: ['Admin - Invoices'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 1)]
    #[OA\Response(response: 200, description: 'Success', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedAdminInvoiceShow'))]
    #[OA\Response(response: 403, description: 'Forbidden')]
    #[OA\Response(response: 404, description: 'Not found')]
    public function show(int $id)
    {
        $invoice = Invoices::with(['saleOrder'])->findOrFail($id);
        $invoice->saleOrder?->withHistoricalAddress();

        return response()->json($invoice, 200);
    }
}
