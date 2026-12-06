<?php

namespace App\Actions\Billing;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentStatus;
use App\Events\InvoicePaid;
use App\Models\Invoice;
use App\Models\Payment;
use App\Notifications\PaymentReceived;
use App\Services\Payments\GatewayManager;
use App\Services\Payments\VerificationResult;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

/**
 * Asks the provider for the real status (never trusts a redirect or a webhook body) and,
 * only on SUCCESS for the expected amount, marks the invoice paid exactly once.
 */
class ConfirmPayment
{
    public function __construct(private readonly GatewayManager $gateways) {}

    public function __invoke(Payment $payment): Payment
    {
        if ($payment->status->isFinal()) {
            return $payment;
        }

        $gateway = $this->gateways->get($payment->gateway);
        $result = $payment->provider_payment_id !== null
            ? $gateway->verify($payment->provider_payment_id)
            : ($payment->provider_session_id !== null ? $gateway->sessionStatus($payment->provider_session_id) : null);

        if ($result === null) {
            return $payment;
        }

        $paidNow = DB::transaction(function () use ($payment, $result): bool {
            /** @var Payment $locked */
            $locked = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            if ($locked->status->isFinal()) {
                return false;
            }

            $status = $this->acceptedStatus($locked, $result);
            $locked->forceFill([
                'status' => $status,
                'provider_payment_id' => $result->paymentId ?? $locked->provider_payment_id,
                'charged' => $result->charged,
                'fee' => $result->fee,
                'net_amount' => $result->netAmount,
                'verified_at' => $status->isFinal() ? now() : null,
            ])->save();

            if ($status !== PaymentStatus::Success) {
                return false;
            }

            /** @var Invoice $invoice */
            $invoice = Invoice::query()->lockForUpdate()->findOrFail($locked->invoice_id);
            if ($invoice->isPaid()) {
                return false;
            }
            $invoice->forceFill(['status' => InvoiceStatus::Paid, 'paid_at' => now()])->save();

            return true;
        });

        $payment->refresh();
        if ($paidNow) {
            $payment->invoice->client->notify(new PaymentReceived($payment));
            InvoicePaid::dispatch($payment->invoice);
        }

        return $payment;
    }

    /** A success for a different amount or currency is never accepted (logged for manual review). */
    private function acceptedStatus(Payment $payment, VerificationResult $result): PaymentStatus
    {
        if ($result->status !== PaymentStatus::Success) {
            return $result->status;
        }

        $paid = $result->charged ?? $result->netAmount;
        $amountMatches = $paid === null || Money::decimalToMinor($paid) >= $payment->amount * 100;
        $currencyMatches = $result->currency === null || strtoupper($result->currency) === $payment->currency;

        if (! $amountMatches || ! $currencyMatches) {
            logger()->warning('payment amount mismatch', ['payment' => $payment->id]);

            return PaymentStatus::Pending;
        }

        return PaymentStatus::Success;
    }
}
