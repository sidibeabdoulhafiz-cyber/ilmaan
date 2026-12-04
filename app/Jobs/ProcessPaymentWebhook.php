<?php

namespace App\Jobs;

use App\Actions\Billing\ConfirmPayment;
use App\Enums\PaymentStatus;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PaymentEvent;
use App\Services\Payments\GatewayException;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Queue\Queueable;

/** A verified webhook is only a signal: matching pending payments are re-verified with the provider. */
class ProcessPaymentWebhook implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    /** @var array<int, int> */
    public array $backoff = [10, 30, 60, 300];

    public function __construct(
        public readonly int $paymentEventId,
        public readonly string $gateway,
        public readonly ?string $paymentId,
        public readonly ?string $sessionId,
        public readonly ?string $invoiceReference,
    ) {}

    public function handle(ConfirmPayment $confirm): void
    {
        foreach ($this->candidates() as $payment) {
            try {
                $confirm($payment);
            } catch (GatewayException $e) {
                if ($e->isRetryable()) {
                    throw $e;
                }
                logger()->warning('payment verification failed', ['payment' => $payment->id, 'status' => $e->httpStatus]);
            }
        }

        PaymentEvent::query()->whereKey($this->paymentEventId)->update(['processed_at' => now()]);
    }

    /** @return Collection<int, Payment> */
    private function candidates(): Collection
    {
        $pending = Payment::query()->where('gateway', $this->gateway)->where('status', PaymentStatus::Pending->value);

        if ($this->paymentId !== null && (clone $pending)->where('provider_payment_id', $this->paymentId)->exists()) {
            return (clone $pending)->where('provider_payment_id', $this->paymentId)->get();
        }
        if ($this->sessionId !== null && (clone $pending)->where('provider_session_id', $this->sessionId)->exists()) {
            return (clone $pending)->where('provider_session_id', $this->sessionId)->get();
        }
        if ($this->invoiceReference !== null) {
            $invoiceId = Invoice::query()->where('number', $this->invoiceReference)->value('id');

            return (clone $pending)->where('invoice_id', $invoiceId)->get();
        }

        // No usable hint: re-check recent pending payments (bounded).
        return $pending->where('created_at', '>=', now()->subDays(2))->latest('id')->limit(20)->get();
    }
}
