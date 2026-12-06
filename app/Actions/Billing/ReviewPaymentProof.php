<?php

namespace App\Actions\Billing;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentStatus;
use App\Enums\ProofStatus;
use App\Events\InvoicePaid;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PaymentProof;
use App\Models\User;
use App\Notifications\PaymentProofRejected;
use App\Notifications\PaymentReceived;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** CDC 12, plan B: a manager accepts a checked transfer (the invoice is then paid like any payment) or refuses it with a reason. */
class ReviewPaymentProof
{
    public function approve(PaymentProof $proof, User $reviewer): Payment
    {
        $payment = DB::transaction(function () use ($proof, $reviewer): ?Payment {
            /** @var PaymentProof $locked */
            $locked = PaymentProof::query()->lockForUpdate()->findOrFail($proof->id);
            /** @var Invoice $invoice */
            $invoice = Invoice::query()->lockForUpdate()->findOrFail($locked->invoice_id);
            if ($locked->status !== ProofStatus::Pending || ! $invoice->status->isPayable()) {
                return null;
            }

            $payment = $invoice->payments()->create([
                'gateway' => 'manual',
                'idempotency_key' => (string) Str::uuid(),
                'provider_payment_id' => $locked->operator->value.':'.$locked->reference,
                'amount' => $invoice->amountDue(),
                'currency' => (string) config('payments.currency'),
                'status' => PaymentStatus::Success,
                'verified_at' => now(),
            ]);
            $invoice->forceFill(['status' => InvoiceStatus::Paid, 'paid_at' => now()])->save();
            $locked->forceFill(['status' => ProofStatus::Approved, 'payment_id' => $payment->id, 'reviewed_by' => $reviewer->id, 'reviewed_at' => now()])->save();

            return $payment;
        });

        if ($payment === null) {
            throw ValidationException::withMessages(['proof' => 'Ce justificatif a déjà été traité, ou la facture n’est plus à payer.']);
        }

        $payment->invoice->client->notify(new PaymentReceived($payment));
        InvoicePaid::dispatch($payment->invoice);

        return $payment;
    }

    public function reject(PaymentProof $proof, User $reviewer, string $reason): void
    {
        if ($proof->status !== ProofStatus::Pending) {
            throw ValidationException::withMessages(['proof' => 'Ce justificatif a déjà été traité.']);
        }

        $proof->forceFill(['status' => ProofStatus::Rejected, 'rejection_reason' => $reason, 'reviewed_by' => $reviewer->id, 'reviewed_at' => now()])->save();
        $proof->user->notify(new PaymentProofRejected($proof));
    }
}
