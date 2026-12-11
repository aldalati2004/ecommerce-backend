<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\Payment\StorePaymentRequest;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\SaleOrders;
use App\Models\User;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use OpenApi\Attributes as OA;

class PaymentController extends Controller
{
    #[OA\Get(
        path: '/api/paymentuser',
        description: 'List my payments',
        summary: 'List my payments',
        security: [['Bearer' => []]],
        tags: ['User - Payments'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Response(response: 200, description: 'Success', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedUserPaymentViewmyPayments'))]
    public function viewmyPayments()
    {
        $payment = Payment::whereHas('saleOrder', fn ($query) => $query->where('user_id', Auth::id()))
            ->with('paymentMethod')
            ->get();

        return response()->json(['payment' => $payment], 200);
    }

    #[OA\Post(
        path: '/api/paymentuser',
        description: 'Create payment',
        summary: 'Create payment',
        security: [['Bearer' => []]],
        tags: ['User - Payments'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\RequestBody(
        content: new OA\MediaType(
            mediaType: 'application/json',
            schema: new OA\Schema(type: 'object')
        )
    )]
    #[OA\Response(response: 201, description: 'Success', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedUserPaymentStore'))]
    #[OA\Response(response: 422, description: 'Validation error')]
    public function store(StorePaymentRequest $request)
    {
        $validated = $request->validated();
        /** @var User $user */
        $user = Auth::user();
        $order = DB::transaction(function () use ($validated, $user) {
            $order = SaleOrders::where('user_id', $user->id)->lockForUpdate()->findOrFail($validated['sale_order_id']);
            if ($order->payment()->withTrashed()->exists()) {
                throw new HttpResponseException(
                    response()->json(['message' => 'A payment already exists for this order'], 422)
                );
            }
            if ($order->status !== 'pending') {
                throw ValidationException::withMessages(['sale_order_id' => 'This order cannot accept a payment.']);
            }

            $method = PaymentMethod::availableAtCheckout()
                ->where(fn ($methods) => $methods->whereNull('code')->orWhere('code', PaymentMethod::CASH))
                ->find($validated['payment_method_id']);
            if (! $method) {
                throw ValidationException::withMessages(['payment_method_id' => 'This method is unavailable for this payment endpoint. Select Sham Cash at checkout.']);
            }

            $order->payment()->create([
                'payment_method_id' => $method->id,
                'payment_method_name' => $method->name,
                'payment_method_code' => $method->code,
                'amount' => $order->payableAmount(),
                'status' => 'pending',
                'currency_code' => $order->currency_code ?? 'USD',
                'exchange_rate' => $order->exchange_rate ?? 1,
                'amount_usd' => $order->total_usd ?? $order->total,
            ]);

            return $order;
        }, 3);

        return response()->json(
            ['message' => 'the Payment successful', $order],
            201
        );
    }
}
