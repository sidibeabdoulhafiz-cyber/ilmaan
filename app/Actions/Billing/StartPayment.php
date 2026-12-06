<?php

namespace App\Actions\Billing;

use App\Enums\PaymentStatus;
use App\Models\Invoice;
use App\Models\Payment;
use App\Services\Payments\CheckoutRequest;
use App\Services\Payments\GatewayException;
use App\Services\Payments\GatewayManager;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * CDC 12: the amount always comes from the invoice on the server (minus the credit used); a pending, unexpired checkout
 * for the same invoice and amount is reused so a double click never opens two payments.
 */
class StartPayment
{
    public function __construct(private readonly GatewayManager $gateways) {}

    public function __invoke(Invoice $invoice): Payment
    {
        if (! $invoice->status->isPayable()) {
            throw ValidationException::withMessages(['invoice' => 'Cette facture n’est pas à payer.']);
        }

        return Cache::lock('start-payment:'.$invoice->id, 15)->block(10, function () use ($invoice): Payment {
            $gateway = $this->gateways->default();

            $existing = $invoice->payments()
                ->where('gateway', $gateway->name())
                ->where('status', PaymentStatus::Pending->value)
                ->where('amount', $invoice->amountDue())
                ->latest('id')
                ->first();
            if ($existing instanceof Payment && $existing->isReusable()) {
                return $existing;
            }

            $invoice->loadMissing('client', 'entity');
            $payment = $invoice->payments()->create([
                'gateway' => $gateway->name(),
                'idempotency_key' => (string) Str::uuid(),
                'amount' => $invoice->amountDue(),
                'currency' => (string) config('payments.currency'),
                'status' => PaymentStatus::Pending,
            ]);

            try {
                $session = $gateway->createCheckout(new CheckoutRequest(
                    amount: $invoice->amountDue(),
                    currency: $payment->currency,
                    customerEmail: $invoice->client->email,
                    customerName: $invoice->client->name,
                    customerPhone: $invoice->client->phone,
                    description: 'Facture '.$invoice->number,
                    returnUrl: route('client.payments.return', $payment),
                    metadata: ['invoice' => $invoice->number, 'payment' => (string) $payment->id],
                    idempotencyKey: $payment->idempotency_key,
                ));
            } catch (GatewayException $e) {
                $payment->forceFill(['status' => PaymentStatus::Failed])->save();

                throw ValidationException::withMessages(['payment' => 'Le paiement n’a pas pu démarrer. Réessayez dans quelques instants.']);
            }

            $payment->forceFill([
                'provider_session_id' => $session->sessionId,
                'provider_payment_id' => $session->paymentId,
                'checkout_url' => $session->checkoutUrl,
                'expires_at' => $session->expiresAt,
            ])->save();

            return $payment;
        });
    }
}
