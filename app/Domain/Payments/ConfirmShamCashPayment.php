<?php

namespace App\Domain\Payments;

use App\Domain\Orders\OrderNotifications;
use App\Models\Invoices;
use App\Models\Payment;
use App\Models\SaleOrders;
use App\Models\ShamCashReview;
use Brick\Math\BigDecimal;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ConfirmShamCashPayment
{
    public function __construct(private readonly OrderNotifications $notifications) {}

    /**
     * The caller must authenticate the provider and establish that the transfer succeeded.
     */
    public function confirm(
        string $merchantReference,
        string $transactionId,
        string $amount,
        string $currency,
        bool $requireSubmittedReference = false,
        ?int $reviewedBy = null,
    ): Invoices {
        $reference = strtoupper($transactionId);

        try {
            $result = DB::transaction(function () use ($merchantReference, $reference, $amount, $currency, $requireSubmittedReference, $reviewedBy): Invoices|ShamCashReview {
                $orderId = Payment::where('merchant_reference', $merchantReference)->firstOrFail()->sale_order_id;
                $order = SaleOrders::lockForUpdate()->findOrFail($orderId);
                $payment = $order->shamCashPayment(lock: true);

                if ($payment->merchant_reference !== $merchantReference) {
                    throw ValidationException::withMessages(['payment' => 'The reference does not match the order.']);
                }

                $requiredAmount = $order->payableAmount();
                $requiredCurrency = $order->currency_code;
                $received = BigDecimal::of($amount);
                $amountComparison = $received->compareTo($requiredAmount);
                $reason = match (true) {
                    $currency !== $requiredCurrency => 'currency_mismatch',
                    $amountComparison < 0 => 'underpaid',
                    $amountComparison > 0 => 'overpaid',
                    default => 'matched',
                };
                if ($payment->status === 'paid' && $order->status === 'paid'
                    && $reason === 'matched'
                    && strtoupper((string) $payment->provider_transaction_id) === $reference) {
                    return $order->invoice()->firstOrFail();
                }

                ShamCashCurrency::validate($requiredCurrency);

                $previousReview = $payment->latestShamCashReview;
                if (($requireSubmittedReference || $previousReview !== null)
                    && $payment->transfer_reference !== $reference) {
                    throw ValidationException::withMessages(['transfer_reference' => 'Confirm the reference submitted by the customer.']);
                }

                if ($order->status !== 'pending' || ! in_array($payment->status, ['pending', 'failed'], true)) {
                    throw ValidationException::withMessages(['payment' => 'This order cannot accept this confirmation.']);
                }

                if (Payment::confirmedShamCashReferenceExists($reference)) {
                    throw ValidationException::withMessages(['transaction_id' => 'This transaction is already linked to an order.']);
                }

                if (! $received->isPositive()) {
                    throw ValidationException::withMessages([
                        'amount' => __('payment.amount_mismatch', ['amount' => $requiredAmount, 'currency' => $requiredCurrency]),
                    ]);
                }

                if ($previousReview !== null && $previousReview->reason === $reason
                    && $previousReview->received_currency === $currency
                    && $received->isEqualTo((string) $previousReview->received_amount)) {
                    return $previousReview;
                }

                $review = $payment->shamCashReviews()->create([
                    'reviewed_by' => $reviewedBy,
                    'transfer_reference' => $reference,
                    'required_amount' => $requiredAmount,
                    'required_currency' => $requiredCurrency,
                    'received_amount' => $amount,
                    'received_currency' => $currency,
                    'reason' => $reason,
                ]);

                if ($reason !== 'matched') {
                    $payment->forceFill(['transfer_reference' => $reference])->save();
                    $this->notifications->customer(
                        $order,
                        $reason === 'underpaid' ? 'payment_underpaid' : 'payment_review',
                        'payment-review:'.$review->id,
                    );

                    return $review;
                }

                $payment->forceFill([
                    'provider_transaction_id' => $reference,
                    'transfer_reference' => $reference,
                    'amount' => $requiredAmount,
                    'currency_code' => $requiredCurrency,
                    'paid_at' => now(),
                    'collected_by' => $reviewedBy,
                    'status' => 'paid',
                ])->save();
                $order->update(['status' => 'paid']);
                $invoice = $order->issueInvoice();
                $this->notifications->customer($order, 'payment_confirmed');

                return $invoice->refresh();
            }, 3);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['transaction_id' => 'This transaction is already linked to an order.']);
        }

        if ($result instanceof ShamCashReview) {
            $field = $result->reason === 'currency_mismatch' ? 'currency_code' : 'amount';
            throw ValidationException::withMessages([$field => $result->details()['message']]);
        }

        return $result;
    }
}
