<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\PaymentResource;
use App\Models\Payment;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class PaymentController extends Controller
{
    public function index()
    {
        $payments = QueryBuilder::for(Payment::query())
            ->with(['saleOrder', 'paymentMethod'])
            ->allowedFilters(
                AllowedFilter::exact('status'),
                AllowedFilter::exact('payment_method_id'),
                AllowedFilter::exact('sale_order_id'),
            )
            ->allowedSorts('created_at', 'amount', 'status')
            ->defaultSort('-created_at')
            ->paginate(10)
            ->appends(request()->query());

        return PaymentResource::collection($payments);
    }



    public function show(int $id)
    {
        $payment = Payment::findOrFail($id);
        return response()->json($payment, 200);
    }

    public function confirmpayment(int $id)
    {
        $payment = Payment::with(['saleOrder', 'paymentMethod'])
            ->findOrFail($id);

        if ($payment->status === 'paid') {
            return response()->json([
                'message' => 'عملية الدفع مؤكدة مسبقاً.',
            ], 422);
        }

        $payment->update([
            'status' => 'paid',
            'paid_at' => now(),
        ]);
        return new PaymentResource($payment->load([
            'saleOrder',
            'paymentMethod',
        ]));
    }
}
