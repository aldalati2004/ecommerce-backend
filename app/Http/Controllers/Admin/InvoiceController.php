<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Invoices;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class InvoiceController extends Controller
{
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
                        $query->where(function ($query) use ($value) {
                            $query->where('invoice_number', 'ILIKE', "%{$value}%")
                                ->orWhere('issued_at', 'ILIKE', "%{$value}%");
                        });
                    }
                )
            )->allowedSorts('invoice_number', 'issued_at')->defaultSort('-invoice_number')
            ->append(request()->query());
        return response()->json($invoice, 200);
    }

    public function show(int $id){
        $invoice = Invoices::with(['saleOrder'])->findOrFail($id);
        return response()->json($invoice, 200);
    }

   
}
