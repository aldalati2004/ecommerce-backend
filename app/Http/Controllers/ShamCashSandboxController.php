<?php

namespace App\Http\Controllers;

use App\Domain\Payments\ConfirmShamCashPayment;
use App\Models\SaleOrders;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use OpenApi\Attributes as OA;

class ShamCashSandboxController extends Controller
{
    #[OA\Post(
        path: '/api/payment-sandbox/sham-cash/{order}/confirm',
        summary: 'Simulate a verified Sham Cash transfer and issue its invoice',
        description: 'Only available in the enabled SQLite testing environment. Authorize as the order owner. Copy the checkout reference, exact amount and currency. Repeat the same transaction ID to receive the same invoice.',
        security: [['Bearer' => []]],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['merchant_reference', 'transaction_id', 'amount', 'currency_code'],
            properties: [
                new OA\Property(property: 'merchant_reference', type: 'string', format: 'uuid'),
                new OA\Property(property: 'transaction_id', type: 'string', example: 'test-transfer-001'),
                new OA\Property(property: 'amount', type: 'string', example: '150000'),
                new OA\Property(property: 'currency_code', type: 'string', example: 'SYP'),
            ],
        )),
        tags: ['Payment Sandbox'],
    )]
    #[OA\Parameter(name: 'order', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 200, description: 'Payment confirmed, with the same invoice on retry', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedStorefrontShamCashSandboxInvoke'))]
    #[OA\Response(response: 404, description: 'Sandbox disabled or order not found for this customer')]
    #[OA\Response(response: 422, description: 'Transfer details do not match or the transaction is already used')]
    public function __invoke(Request $request, int $order, ConfirmShamCashPayment $confirmation)
    {
        abort_unless(
            app()->environment('testing') && config('payments.sham_cash_sandbox') && DB::getDriverName() === 'sqlite',
            404,
        );

        $payment = SaleOrders::where('user_id', $request->user()->id)->findOrFail($order)->shamCashPayment();
        $data = $request->validate([
            'merchant_reference' => ['required', 'uuid'],
            'transaction_id' => ['required', 'string', 'max:100', 'regex:/\A[A-Za-z0-9_-]+\z/'],
            'amount' => ['required', 'string', 'regex:/\A\d{1,12}(?:\.\d{1,4})?\z/'],
            'currency_code' => ['required', 'string', 'regex:/\A[A-Z]{3}\z/'],
        ]);

        if ($payment->merchant_reference !== $data['merchant_reference']) {
            throw ValidationException::withMessages(['merchant_reference' => 'This reference does not belong to the order.']);
        }

        $invoice = $confirmation->confirm($data['merchant_reference'], $data['transaction_id'], $data['amount'], $data['currency_code']);

        return response()->json([
            'simulation' => true,
            'order_id' => $order,
            'order_status' => 'paid',
            'invoice' => $invoice,
        ]);
    }
}
