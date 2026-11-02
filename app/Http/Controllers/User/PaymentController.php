<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\Payment\StorePaymentRequest;
use App\Models\Payment;
use App\Models\SaleOrders;
use Illuminate\Support\Facades\Auth;

class PaymentController extends Controller
{

    public function viewmyPayments()
    {
        $payment = Payment::where('sale_order_id', Auth::id())->get();
        return response()->json(['payment' => $payment], 200);
    }
    public function store(StorePaymentRequest $request)
    {
        $validated = $request->validated();
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $order = SaleOrders::where('user_id', $user->id)
            ->findOrFail($validated['sale_order_id']);
        $order->payment()->create([
            'payment_method_id' => $validated['payment_method_id'],
            'amount' => $order->total_amount,
            'status' => 'pending',
        ]);

        return response()->json(
            ['message' => 'the Payment successful',$order],
            201
        );
    }
}
