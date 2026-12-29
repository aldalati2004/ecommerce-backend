<?php

namespace App\Http\Controllers;

use App\Domain\Orders\OrderNotifications;
use App\Domain\Payments\ShamCashCurrency;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\SaleOrders;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use OpenApi\Attributes as OA;
use Throwable;

#[OA\Tag(name: 'Sham-Cash', description: 'Customer and staff steps for checkout, transfer verification and invoicing.')]
class ShamCashController extends Controller
{
    #[OA\Post(
        path: '/api/admin/payment-methods/sham-cash/qr',
        summary: 'Upload or replace the Sham Cash receiving QR',
        description: 'Requires update paymentMethods permission. A successful upload enables Sham Cash. Existing orders retain the QR assigned at checkout.',
        operationId: 'uploadShamCashQr',
        security: [['Bearer' => []]],
        requestBody: new OA\RequestBody(required: true, content: new OA\MediaType(
            mediaType: 'multipart/form-data',
            schema: new OA\Schema(required: ['qr_image'], properties: [
                new OA\Property(property: 'qr_image', type: 'string', format: 'binary', description: 'PNG, JPEG or WebP up to 4 MB.'),
            ], type: 'object'),
        )),
        tags: ['Sham-Cash', 'Admin - Payments'],
    )]
    #[OA\Response(response: 200, description: 'QR saved and Sham Cash enabled', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedStorefrontShamCashUpload'))]
    #[OA\Response(response: 403, description: 'Missing permission')]
    #[OA\Response(response: 422, description: 'Invalid image')]
    public function upload(Request $request)
    {
        $request->validate(['qr_image' => ['required', 'image', 'mimes:png,jpg,jpeg,webp', 'max:4096']]);
        $method = PaymentMethod::withTrashed()->where('code', PaymentMethod::SHAM_CASH)->firstOrFail();
        $path = $request->file('qr_image')->store('payments/sham-cash', 'local');
        abort_if($path === false, 500, 'Could not store the receiving QR image.');

        try {
            $method->forceFill(['qr_path' => $path, 'is_active' => true, 'deleted_at' => null])->save();
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }

        return response()->json(['id' => $method->id, 'code' => $method->code, 'is_active' => true]);
    }

    #[OA\Get(
        path: '/api/my-orders/{order}/sham-cash',
        summary: 'Poll for Sham Cash payment status and the invoice',
        description: 'Poll from the checkout screen. An underpaid or awaiting_review result gives the required and received amounts, both currencies, and the reason. The invoice appears after confirmation of the full amount.',
        operationId: 'getShamCashStatus',
        security: [['Bearer' => []]],
        tags: ['Sham-Cash', 'User - Payments'],
    )]
    #[OA\Parameter(name: 'order', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 200, description: 'Transfer instructions and status', content: new OA\JsonContent(ref: '#/components/schemas/ShamCashPayment'))]
    #[OA\Response(response: 404, description: 'Sham Cash order not found for this customer')]
    public function show(Request $request, int $order)
    {
        $saleOrder = $this->ownedOrder($request, $order);
        $payment = $saleOrder->shamCashPayment();
        $status = match (true) {
            $payment->status === 'paid' => 'paid',
            $saleOrder->status === 'pending' => $payment->shamCashStatus(),
            default => $saleOrder->status,
        };

        return response()->json([
            ...$payment->shamCashDetails(),
            'order_id' => $saleOrder->id,
            'order_status' => $status,
            'invoice' => $status === 'paid' ? $saleOrder->invoice()->first() : null,
        ])->header('Cache-Control', 'private, no-store');
    }

    #[OA\Get(
        path: '/api/my-orders/{order}/sham-cash/qr',
        summary: 'Download the receiving QR with the same Bearer token',
        security: [['Bearer' => []]],
        tags: ['User - Payments'],
    )]
    #[OA\Parameter(name: 'order', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 200, description: 'Receiving QR image',
        content: [
            new OA\MediaType(mediaType: 'image/jpeg', schema: new OA\Schema(type: 'string', format: 'binary')),
            new OA\MediaType(mediaType: 'image/png', schema: new OA\Schema(type: 'string', format: 'binary')),
            new OA\MediaType(mediaType: 'image/webp', schema: new OA\Schema(type: 'string', format: 'binary')),
        ],
    )]
    #[OA\Response(response: 404, description: 'Image or order not available')]
    #[OA\Response(response: 422, description: 'Payment requires merchant review before another transfer')]
    public function image(Request $request, int $order)
    {
        $payment = $this->ownedOrder($request, $order)->shamCashPayment();
        if ($issue = $payment->shamCashIssue()) {
            throw ValidationException::withMessages(['amount' => $issue->details()['message']]);
        }
        if ($payment->status !== 'paid') {
            ShamCashCurrency::validate($payment->currency_code);
        }
        $path = $payment->shamCashQrPath();
        $disk = Storage::disk('local');
        abort_unless($path && $disk->exists($path), 404);

        return $disk->response($path, headers: ['Cache-Control' => 'private, no-store']);
    }

    #[OA\Post(
        path: '/api/my-orders/{order}/sham-cash/reference',
        summary: 'Submit the Sham Cash operation number after transferring',
        description: 'Use the customer token and order number. This moves the payment to awaiting_verification. Only a verified transfer confirmation can issue the invoice.',
        operationId: 'submitShamCashReference',
        security: [['Bearer' => []]],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['transfer_reference'],
            properties: [
                new OA\Property(property: 'transfer_reference', type: 'string', example: 'DEMO-301'),
                new OA\Property(
                    property: 'expected_transfer_reference',
                    description: 'Send null for a first submission or the reference displayed when editing began for a correction. Comparison is case-insensitive. Legacy clients omitting this field retain existing eligibility and duplicate checks without stale-reference detection.',
                    type: 'string', maxLength: 100, pattern: '^[A-Za-z0-9][A-Za-z0-9_-]*$', nullable: true, example: null,
                ),
            ],
        )),
        tags: ['Sham-Cash', 'User - Payments'],
    )]
    #[OA\Parameter(name: 'order', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 200, description: 'Awaiting verification', content: new OA\JsonContent(ref: '#/components/schemas/ShamCashPayment'))]
    #[OA\Response(response: 404, description: 'Sham Cash order not found for this customer')]
    #[OA\Response(response: 409, description: 'The expected reference no longer matches or the payment can no longer be edited. Reload the Sham Cash status and review it before manual resubmission.', content: new OA\JsonContent(
        required: ['message'],
        properties: [new OA\Property(property: 'message', type: 'string')],
    ))]
    #[OA\Response(response: 422, description: 'Order cannot accept a reference, or the reference is already used by another order')]
    public function submitReference(Request $request, int $order, OrderNotifications $notifications)
    {
        $validated = $request->validate([
            'transfer_reference' => ['required', 'string', 'max:100', 'regex:/\A[A-Za-z0-9][A-Za-z0-9_-]*\z/'],
            'expected_transfer_reference' => ['sometimes', 'nullable', 'string', 'max:100', 'regex:/\A[A-Za-z0-9][A-Za-z0-9_-]*\z/'],
        ]);
        $reference = strtoupper($validated['transfer_reference']);
        // Explicit null requires an empty reference. Only omission selects legacy behavior.
        $guarded = array_key_exists('expected_transfer_reference', $validated);
        $expected = isset($validated['expected_transfer_reference']) ? strtoupper($validated['expected_transfer_reference']) : null;

        try {
            $payment = DB::transaction(function () use ($request, $order, $reference, $guarded, $expected, $notifications) {
                $saleOrder = $this->ownedOrder($request, $order, lock: true);
                $payment = $saleOrder->shamCashPayment(lock: true);
                ShamCashCurrency::validate($payment->currency_code);

                $open = $saleOrder->status === 'pending' && $payment->merchant_reference
                    && in_array($payment->status, ['pending', 'failed'], true);
                if ($guarded && (! $open || $payment->transfer_reference !== $expected || $payment->shamCashIssue())) {
                    abort(409, __('payment.sham_cash_reference_conflict'));
                }

                if (! $open) {
                    throw ValidationException::withMessages(['transfer_reference' => 'This order cannot accept a transfer reference.']);
                }

                if ($issue = $payment->shamCashIssue()) {
                    if ($payment->transfer_reference === $reference) {
                        return $payment;
                    }

                    throw ValidationException::withMessages(['transfer_reference' => $issue->details()['message']]);
                }

                if (Payment::confirmedShamCashReferenceExists($reference)) {
                    throw ValidationException::withMessages(['transfer_reference' => 'This transfer is already linked to another order.']);
                }

                $payment->forceFill(['transfer_reference' => $reference])->save();
                $key = 'transfer:'.hash('sha256', $reference);
                $notifications->customer($saleOrder, 'transfer_submitted', $key);
                $notifications->staff($saleOrder, 'transfer_to_review', $key, $payment);

                return $payment;
            }, 3);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['transfer_reference' => 'This transfer is already linked to another order.']);
        }

        return response()->json([
            ...$payment->shamCashDetails(),
            'order_id' => $order,
            'order_status' => $payment->shamCashStatus(),
        ]);
    }

    private function ownedOrder(Request $request, int $order, bool $lock = false): SaleOrders
    {
        return SaleOrders::where('user_id', $request->user()->id)
            ->when($lock, fn ($query) => $query->lockForUpdate())
            ->findOrFail($order);
    }
}
