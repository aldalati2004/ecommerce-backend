<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Orders\OrderNotifications;
use App\Domain\Payments\ConfirmCashPayment;
use App\Domain\Payments\ConfirmShamCashPayment;
use App\Domain\Reports\ReportBound;
use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\PaymentResource;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\SaleOrders;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use OpenApi\Attributes as OA;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class PaymentController extends Controller
{
    public function __construct(private readonly OrderNotifications $notifications) {}

    #[OA\Get(
        path: '/api/payments',
        description: 'List payments in the selected branch, including their saved prices, currency and collector. Cashiers see only direct cash and Sham Cash in their assigned branch.',
        summary: 'List payment records',
        operationId: 'listAdminPaymentRecords',
        security: [['Bearer' => []]],
        tags: ['Admin - Payments'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(ref: '#/components/parameters/page')]
    #[OA\Parameter(name: 'filter[status]', in: 'query', schema: new OA\Schema(type: 'string', example: 'paid'))]
    #[OA\Parameter(name: 'filter[verification_status]', in: 'query', schema: new OA\Schema(type: 'string', enum: ['awaiting_verification']))]
    #[OA\Parameter(name: 'filter[currency_code]', in: 'query', schema: new OA\Schema(type: 'string', example: 'SYP'))]
    #[OA\Parameter(name: 'filter[payment_method_id]', in: 'query', schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 200, description: 'Paginated payment records', content: new OA\JsonContent(properties: [
        new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/AdminPaymentRecord')),
    ], type: 'object'))]
    public function index(Request $request)
    {
        $payments = QueryBuilder::for($this->visiblePayments($request))
            ->with([
                'saleOrder' => fn ($order) => $order->withTrashed(),
                'saleOrder.user',
                'paymentMethod' => fn ($method) => $method->withTrashed(),
                'latestShamCashReview',
            ])
            ->allowedFilters(
                AllowedFilter::exact('status'),
                AllowedFilter::callback('verification_status', function (Builder $query, $status) {
                    if ($status !== 'awaiting_verification') {
                        throw ValidationException::withMessages(['verification_status' => 'Select a valid verification filter.']);
                    }
                    $query->awaitingVerification();
                }),
                AllowedFilter::exact('payment_method_id'),
                AllowedFilter::exact('sale_order_id'),
                AllowedFilter::exact('currency_code'),
                AllowedFilter::callback('paid_from', fn ($query, $value) => ReportBound::apply($query, 'paid_at', '>=', $value)),
                AllowedFilter::callback('paid_to', fn ($query, $value) => ReportBound::apply($query, 'paid_at', '<', $value)),
            )
            ->allowedSorts('created_at', 'paid_at', 'amount', 'status')
            ->defaultSort('-created_at')
            ->paginate(10)
            ->appends(request()->query());

        return PaymentResource::collection($payments);
    }

    #[OA\Get(
        path: '/api/payments/{id}',
        description: 'Get the payment and the original product names, quantities, and unit prices charged at checkout. Current catalog prices and exchange rates do not change this record.',
        summary: 'Get payment record and checkout prices',
        operationId: 'getAdminPaymentRecord',
        security: [['Bearer' => []]],
        tags: ['Admin - Payments'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 1)]
    #[OA\Response(response: 200, description: 'Payment record and order items', content: new OA\JsonContent(ref: '#/components/schemas/AdminPaymentRecord'))]
    #[OA\Response(response: 404, description: 'Not found')]
    public function show(Request $request, int $id)
    {
        $payment = $this->visiblePayments($request)->with([
            'saleOrder' => fn ($order) => $order->withTrashed(),
            'saleOrder.user',
            'saleOrder.sale_order_items',
            'paymentMethod' => fn ($method) => $method->withTrashed(),
            'latestShamCashReview',
            'shamCashReviews',
        ])->findOrFail($id);

        return response()->json($payment->attributesToArray() + (new PaymentResource($payment))->resolve($request));
    }

    #[OA\Patch(
        path: '/api/payments/{id}/confirm',
        description: 'Cashiers can confirm direct cash or Sham Cash within their branch. Enter the amount and currency actually received. For Sham Cash also enter the submitted operation number. A full match returns the same invoice on repeat confirmation.',
        summary: 'Confirm payment',
        operationId: 'confirmMerchantPayment',
        security: [['Bearer' => []]],
        requestBody: new OA\RequestBody(description: 'Required for direct cash and Sham Cash. Include transfer_reference for Sham Cash only.', content: new OA\JsonContent(
            examples: [
                new OA\Examples(example: 'sham_cash', summary: 'Sham Cash', value: [
                    'transfer_reference' => 'DEMO-301', 'amount' => '150000', 'currency_code' => 'SYP',
                ]),
                new OA\Examples(example: 'cash', summary: 'Direct cash', value: ['amount' => '22.98', 'currency_code' => 'USD']),
            ],
            required: ['amount', 'currency_code'],
            properties: [
                new OA\Property(property: 'transfer_reference', type: 'string', description: 'Required for Sham Cash. Omit for direct cash.'),
                new OA\Property(property: 'amount', type: 'string', example: '150000'),
                new OA\Property(property: 'currency_code', type: 'string', description: 'Currency actually received.', example: 'SYP'),
            ],
        )),
        tags: ['Sham-Cash', 'Admin - Payments'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 1)]
    #[OA\Response(response: 200, description: 'Payment confirmed', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedAdminPaymentConfirmpayment'))]
    #[OA\Response(response: 401, description: 'Unauthenticated')]
    #[OA\Response(response: 403, description: 'Missing confirm payment permission')]
    #[OA\Response(response: 404, description: 'Payment not found')]
    #[OA\Response(response: 422, description: 'An underpayment or mismatch prevents confirmation. An underpayment is recorded for the customer to see.')]
    public function confirmpayment(Request $request, int $id, ConfirmShamCashPayment $confirmation, ConfirmCashPayment $cashConfirmation)
    {
        $existing = $this->visiblePayments($request)->findOrFail($id);
        $isShamCash = $existing->isShamCash();
        if ($isShamCash || $existing->isCash()) {
            $data = $request->validate([
                'transfer_reference' => $isShamCash
                    ? ['required', 'string', 'max:100', 'regex:/\A[A-Za-z0-9][A-Za-z0-9_-]*\z/']
                    : ['prohibited'],
                'amount' => ['required', 'string', 'regex:/\A\d{1,12}(?:\.\d{1,4})?\z/'],
                'currency_code' => ['required', 'string', 'regex:/\A[A-Z]{3}\z/'],
            ]);

            if ($isShamCash && ! $existing->merchant_reference) {
                throw ValidationException::withMessages(['payment' => 'This order does not have a checkout reference.']);
            }

            $invoice = $isShamCash ? $confirmation->confirm(
                $existing->merchant_reference,
                $data['transfer_reference'],
                $data['amount'],
                $data['currency_code'],
                requireSubmittedReference: true,
                reviewedBy: $request->user()->id,
            ) : $cashConfirmation->confirm($existing, $data['amount'], $data['currency_code'], $request->user()->id);

            return (new PaymentResource($existing->refresh()->load(['saleOrder.user', 'paymentMethod'])))
                ->additional(['invoice' => $invoice]);
        }

        $payment = DB::transaction(function () use ($id, $request) {
            [$order, $payment] = $this->lockOrderAndPayment($id);
            $methodCode = $payment->paymentMethod()->withTrashed()->value('code');

            if ($order?->status === 'cancelled') {
                throw ValidationException::withMessages(['payment' => 'The order has been cancelled.']);
            }

            if ($methodCode === PaymentMethod::VISA_TEST) {
                throw ValidationException::withMessages(['payment' => 'Visa simulation cannot confirm a real order.']);
            }

            if (! in_array($payment->status, ['pending', 'failed'], true)) {
                throw ValidationException::withMessages(['payment' => 'Cannot confirm a payment with status: '.$payment->status]);
            }

            $payment->forceFill([
                'status' => 'paid',
                'paid_at' => now(),
                'collected_by' => $request->user()->id,
            ])->save();

            if ($order && $order->status === 'pending') {
                $order->update(['status' => 'paid']);
            }
            if ($order) {
                $this->notifications->customer($order, 'payment_confirmed');
            }

            return $payment;
        });

        return new PaymentResource($payment->load([
            'saleOrder.user',
            'paymentMethod',
        ]));
    }

    private function visiblePayments(Request $request): Builder
    {
        return Payment::query()->when(
            $request->user()->hasRole('store_staff') && ! $request->user()->hasRole('super_admin'),
            fn (Builder $payments) => $payments->collectableAtCashier(),
        );
    }

    private function lockOrderAndPayment(int $id): array
    {
        $orderId = Payment::findOrFail($id)->sale_order_id;
        $order = SaleOrders::lockForUpdate()->find($orderId);
        $payment = Payment::lockForUpdate()->findOrFail($id);

        return [$order, $payment];
    }
}
