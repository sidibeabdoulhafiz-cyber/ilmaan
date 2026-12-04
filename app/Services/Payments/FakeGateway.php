<?php

namespace App\Services\Payments;

use App\Contracts\PaymentGateway;
use App\Enums\PaymentStatus;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Sandbox gateway (CDC 12): full payment journey without any provider. Never enabled in production.
 * State lives in the cache; webhooks are signed exactly like the real provider (HMAC-SHA256 of "timestamp.body").
 */
class FakeGateway implements PaymentGateway
{
    public function __construct(private readonly string $secret) {}

    public function name(): string
    {
        return 'fake';
    }

    public function createCheckout(CheckoutRequest $request): CheckoutSession
    {
        $sessionId = 'fake_cs_'.Str::lower(Str::random(16));
        $paymentId = 'fake_pay_'.Str::lower(Str::random(16));

        Cache::put($this->key($sessionId), [
            'payment_id' => $paymentId,
            'status' => PaymentStatus::Pending->value,
            'amount' => $request->decimalAmount(),
            'reference' => $request->metadata['invoice'] ?? null,
            'return_url' => $request->returnUrl,
        ], now()->addDay());
        Cache::put($this->key($paymentId), $sessionId, now()->addDay());

        return new CheckoutSession($sessionId, route('fake-checkout.show', $sessionId), now()->addHour(), $paymentId);
    }

    public function verify(string $providerPaymentId): VerificationResult
    {
        $sessionId = Cache::get($this->key($providerPaymentId));
        if (! is_string($sessionId)) {
            throw new GatewayException('Unknown fake payment '.$providerPaymentId, 404);
        }

        return $this->sessionStatus($sessionId);
    }

    public function sessionStatus(string $sessionId): VerificationResult
    {
        $state = $this->session($sessionId);
        $status = PaymentStatus::from($state['status']);
        $fee = $status === PaymentStatus::Success ? number_format((float) $state['amount'] * 0.039, 2, '.', '') : null;

        return new VerificationResult(
            status: $status,
            paymentId: $state['payment_id'],
            charged: $status === PaymentStatus::Success ? $state['amount'] : null,
            netAmount: $fee !== null ? number_format((float) $state['amount'] - (float) $fee, 2, '.', '') : null,
            fee: $fee,
            currency: 'XOF',
        );
    }

    public function parseWebhook(string $rawBody, array $headers): ?WebhookEvent
    {
        $signature = (string) ($headers['x-webhook-signature'] ?? '');
        $timestamp = (string) ($headers['x-webhook-timestamp'] ?? '');

        if (! ctype_digit($timestamp) || abs(time() - (int) $timestamp) > 300) {
            return null;
        }
        if (! hash_equals(hash_hmac('sha256', $timestamp.'.'.$rawBody, $this->secret), $signature)) {
            return null;
        }

        $body = json_decode($rawBody, true);
        $data = is_array($body) && is_array($body['data'] ?? null) ? $body['data'] : [];

        return new WebhookEvent(
            event: (string) ($body['event'] ?? ''),
            eventKey: (string) ($data['id'] ?? ''),
            paymentId: isset($data['id']) ? (string) $data['id'] : null,
            sessionId: isset($data['session_id']) ? (string) $data['session_id'] : null,
            invoiceReference: isset($data['metadata']['invoice']) ? (string) $data['metadata']['invoice'] : null,
        );
    }

    public function refund(string $providerPaymentId, int $amount): void
    {
        // Sandbox: nothing to call.
    }

    /** Simulates the customer's decision on the fake checkout page; returns a signed webhook to deliver. */
    public function complete(string $sessionId, bool $success): FakeWebhook
    {
        $state = $this->session($sessionId);
        $state['status'] = $success ? PaymentStatus::Success->value : PaymentStatus::Failed->value;
        Cache::put($this->key($sessionId), $state, now()->addDay());

        $body = (string) json_encode([
            'event' => $success ? 'transaction.success' : 'transaction.failed',
            'data' => ['id' => $state['payment_id'], 'session_id' => $sessionId, 'metadata' => ['invoice' => $state['reference']]],
        ]);
        $timestamp = (string) time();

        return new FakeWebhook($body, [
            'x-webhook-signature' => hash_hmac('sha256', $timestamp.'.'.$body, $this->secret),
            'x-webhook-timestamp' => $timestamp,
        ], (string) $state['return_url'], $success);
    }

    /** @return array{payment_id: string, status: string, amount: string, reference: ?string, return_url: string} */
    public function session(string $sessionId): array
    {
        $state = Cache::get($this->key($sessionId));
        if (! is_array($state)) {
            throw new GatewayException('Unknown fake session '.$sessionId, 404);
        }

        /** @var array{payment_id: string, status: string, amount: string, reference: ?string, return_url: string} $state */
        return $state;
    }

    private function key(string $id): string
    {
        return 'fake-gateway:'.$id;
    }
}
