<?php

namespace App\Domain\Payments;

use App\Domain\Orders\OrderNotifications;
use App\Models\Invoices;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\SaleOrders;
use Brick\Math\BigDecimal;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ConfirmCashPayment
{
    public function __construct(private readonly OrderNotifications $notifications) {}

    public function confirm(Payment $payment, string $amount, string $currency, int $collectorId): Invoices
    {
        return $this->collect($payment, $amount, $currency, $collectorId, legacy: false);
    }

    public function confirmLegacy(Payment $payment, string $amount, string $currency, int $collectorId): Invoices
    {
        return $this->collect($payment, $amount, $currency, $collectorId, legacy: true);
    }

    private function collect(Payment $payment, string $amount, string $currency, int $collectorId, bool $legacy): Invoices
    {
        return DB::transaction(function () use ($payment, $amount, $currency, $collectorId, $legacy) {
            $order = SaleOrders::lockForUpdate()->findOrFail($payment->sale_order_id);
            $payment = $order->payment()->lockForUpdate()->findOrFail($payment->id);
            if ($legacy) {
                abort_if($payment->isCash() || $payment->isShamCash(), 404);
                if ($payment->recordedMethodCode() === PaymentMethod::VISA_TEST) {
                    throw ValidationException::withMessages(['payment' => 'Visa simulation cannot confirm a real order.']);
                }
            } else {
                abort_unless($payment->isCash(), 404);
            }

            $received = BigDecimal::of($amount);
            $required = $order->payableAmount();
            $currencyCode = $order->currency_code ?? $payment->currency_code;
            if ($currency !== $currencyCode) {
                throw ValidationException::withMessages([
                    'currency_code' => __('payment.currency_mismatch', ['currency' => $currencyCode]),
                ]);
            }
            if (! $received->isPositive() || ! $received->isEqualTo($required)) {
                throw ValidationException::withMessages([
                    'amount' => __('payment.amount_mismatch', ['amount' => $required, 'currency' => $currencyCode]),
                ]);
            }

            if ($payment->status === 'paid' && in_array($order->status, ['paid', 'shipped', 'delivered'], true)) {
                return $order->issueInvoice()->refresh();
            }
            $eligible = $legacy ? ['pending', 'shipped', 'delivered'] : ['pending'];
            if (! in_array($order->status, $eligible, true) || ! in_array($payment->status, ['pending', 'failed'], true)) {
                throw ValidationException::withMessages(['payment' => 'This order cannot accept this confirmation.']);
            }

            $payment->forceFill(['status' => 'paid', 'paid_at' => now(), 'collected_by' => $collectorId])->save();
            if ($order->status === 'pending') {
                $order->update(['status' => 'paid']);
            }
            $invoice = $order->issueInvoice();
            $this->notifications->customer($order, 'payment_confirmed');

            return $invoice->refresh();
        }, 3);
    }
}
