<?php

namespace App\Services\Payments;

use App\Contracts\PaymentGateway;
use App\Enums\PaymentStatus;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * SasPay adapter, built only from the official OpenAPI specification (docs.saspay.me/api-reference/openapi.json):
 * POST /checkout-sessions/, GET /checkout-sessions/{id}/status/, GET /payments/{payment_id}/verify/.
 * The API key never leaves the server and is never logged.
 */
class SasPayGateway implements PaymentGateway
{
    public function __construct(
        private readonly string $baseUrl,
        private readonly string $apiKey,
        private readonly string $webhookSecret,
        private readonly int $timeout = 20,
    ) {}

    public function name(): string
    {
        return 'saspay';
    }

    public function createCheckout(CheckoutRequest $request): CheckoutSession
    {
        $payload = array_filter([
            'amount' => $request->decimalAmount(),
            'currency' => $request->currency,
            'description' => $request->description,
            'country' => 'CI',
            'customer_email' => $request->customerEmail,
            'customer_name' => $request->customerName,
            'customer_phone' => $request->customerPhone,
            'return_url' => $request->returnUrl,
            'metadata' => $request->metadata,
            'expires_at' => now()->addHour()->toIso8601ZuluString(),
        ], fn (mixed $value): bool => $value !== null && $value !== '');

        $data = $this->data($this->send(fn (PendingRequest $http) => $http
            ->withHeaders(['Idempotency-Key' => $request->idempotencyKey])
            ->post('/checkout-sessions/', $payload), 'checkout'));

        $sessionId = (string) ($data['id'] ?? '');
        $checkoutUrl = (string) ($data['checkout_url'] ?? '');
        if ($sessionId === '' || $checkoutUrl === '') {
            throw new GatewayException('Checkout session response without id or checkout_url');
        }

        return new CheckoutSession(
            sessionId: $sessionId,
            checkoutUrl: $checkoutUrl,
            expiresAt: isset($data['expires_at']) && is_string($data['expires_at']) ? Carbon::parse($data['expires_at']) : now()->addHour(),
        );
    }

    public function verify(string $providerPaymentId): VerificationResult
    {
        $data = $this->data($this->send(fn (PendingRequest $http) => $http
            ->get('/payments/'.rawurlencode($providerPaymentId).'/verify/'), 'verify'));

        return new VerificationResult(
            status: $this->mapTransactionStatus((string) ($data['status'] ?? '')),
            paymentId: isset($data['id']) ? (string) $data['id'] : $providerPaymentId,
            charged: isset($data['debited_amount']) ? (string) $data['debited_amount'] : null,
            netAmount: isset($data['net_amount']) ? (string) $data['net_amount'] : null,
            fee: isset($data['client_fee']) ? (string) $data['client_fee'] : null,
            currency: isset($data['currency']) ? (string) $data['currency'] : null,
        );
    }

    public function sessionStatus(string $sessionId): VerificationResult
    {
        $data = $this->data($this->send(fn (PendingRequest $http) => $http
            ->get('/checkout-sessions/'.rawurlencode($sessionId).'/status/'), 'session-status'));

        $transactionId = isset($data['transaction_id']) && is_string($data['transaction_id']) ? $data['transaction_id'] : null;

        // The session status alone never marks a payment paid: a SUCCESS transaction is re-verified by id.
        if ($transactionId !== null && strtoupper((string) ($data['transaction_status'] ?? '')) === 'SUCCESS') {
            return $this->verify($transactionId);
        }

        $sessionStatus = strtoupper((string) ($data['status'] ?? ''));
        $status = match (true) {
            in_array($sessionStatus, ['EXPIRED', 'CANCELLED'], true) => PaymentStatus::Expired,
            strtoupper((string) ($data['transaction_status'] ?? '')) === 'FAILED' => PaymentStatus::Failed,
            default => PaymentStatus::Pending,
        };

        return new VerificationResult(status: $status, paymentId: $transactionId);
    }

    public function parseWebhook(string $rawBody, array $headers): ?WebhookEvent
    {
        $signature = strtolower((string) ($headers['x-webhook-signature'] ?? ''));
        $timestamp = (string) ($headers['x-webhook-timestamp'] ?? '');

        if ($this->webhookSecret === '' || ! ctype_digit($timestamp) || abs(time() - (int) $timestamp) > 300) {
            return null;
        }
        if (! hash_equals(hash_hmac('sha256', $timestamp.'.'.$rawBody, $this->webhookSecret), $signature)) {
            return null;
        }

        $body = json_decode($rawBody, true);
        $body = is_array($body) ? $body : [];
        $data = is_array($body['data'] ?? null) ? $body['data'] : [];
        $metadata = is_array($data['metadata'] ?? null) ? $data['metadata'] : [];

        // The shape of "data" is not specified (Q27): ids are optional hints, the payment is always re-verified.
        return new WebhookEvent(
            event: (string) ($body['event'] ?? $headers['x-webhook-event'] ?? ''),
            eventKey: isset($data['id']) && is_scalar($data['id']) ? (string) $data['id'] : hash('sha256', $rawBody),
            paymentId: isset($data['id']) && is_string($data['id']) ? $data['id'] : null,
            sessionId: null,
            invoiceReference: isset($metadata['invoice']) && is_string($metadata['invoice']) ? $metadata['invoice'] : null,
        );
    }

    public function refund(string $providerPaymentId, int $amount): void
    {
        // TODO(owner): no refund endpoint in the OpenAPI specification (Q28). Refunds are done from the provider dashboard.
        throw new GatewayException('Refunds are not available through the API.', 422);
    }

    private function mapTransactionStatus(string $status): PaymentStatus
    {
        return match (strtoupper($status)) {
            'SUCCESS' => PaymentStatus::Success,
            'FAILED', 'CANCELLED' => PaymentStatus::Failed,
            default => PaymentStatus::Pending,
        };
    }

    /** @param  callable(PendingRequest): Response  $call */
    private function send(callable $call, string $operation): Response
    {
        if ($this->apiKey === '') {
            throw new GatewayException('Missing API key');
        }

        try {
            $response = $call(Http::baseUrl(rtrim($this->baseUrl, '/'))
                ->withToken($this->apiKey)
                ->acceptJson()
                ->timeout($this->timeout));
        } catch (ConnectionException $e) {
            Log::warning('payment gateway unreachable', ['gateway' => 'saspay', 'operation' => $operation]);

            throw new GatewayException('Gateway unreachable: '.$e->getMessage());
        }

        if ($response->failed()) {
            $code = $response->json('error.code');
            Log::warning('payment gateway error', [
                'gateway' => 'saspay', 'operation' => $operation, 'status' => $response->status(),
                'code' => is_string($code) ? $code : null,
            ]);

            throw new GatewayException('Gateway error '.$response->status().(is_string($code) ? ' '.$code : ''), $response->status());
        }

        return $response;
    }

    /**
     * Accepts both the documented envelope {"success": true, "data": {...}} and a bare object.
     *
     * @return array<string, mixed>
     */
    private function data(Response $response): array
    {
        $json = $response->json();
        if (! is_array($json)) {
            return [];
        }

        return is_array($json['data'] ?? null) ? $json['data'] : $json;
    }
}
