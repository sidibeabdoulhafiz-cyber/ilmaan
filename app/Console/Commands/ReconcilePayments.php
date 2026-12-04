<?php

namespace App\Console\Commands;

use App\Actions\Billing\ConfirmPayment;
use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Services\Payments\GatewayException;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/** Safety net when a webhook is lost: re-verifies recent pending payments and expires stale ones. */
#[Signature('payments:reconcile')]
#[Description('Re-verify pending payments with the provider')]
class ReconcilePayments extends Command
{
    public function handle(ConfirmPayment $confirm): int
    {
        $payments = Payment::query()
            ->where('status', PaymentStatus::Pending->value)
            ->where('created_at', '>=', now()->subDays(3))
            ->where('created_at', '<=', now()->subMinutes(2))
            ->oldest('id')->limit(50)->get();

        foreach ($payments as $payment) {
            try {
                $payment = $confirm($payment);
            } catch (GatewayException $e) {
                if ($e->httpStatus === 429) {
                    break;
                }

                continue;
            }

            if ($payment->status === PaymentStatus::Pending && $payment->expires_at?->addHour()->isPast()) {
                $payment->forceFill(['status' => PaymentStatus::Expired])->save();
            }
        }

        $this->info($payments->count().' paiement(s) vérifié(s).');

        return self::SUCCESS;
    }
}
