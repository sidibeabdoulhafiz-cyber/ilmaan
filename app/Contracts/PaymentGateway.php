<?php

namespace App\Contracts;

use App\Services\Payments\CheckoutRequest;
use App\Services\Payments\CheckoutSession;
use App\Services\Payments\GatewayException;
use App\Services\Payments\VerificationResult;
use App\Services\Payments\WebhookEvent;

/**
 * CDC 7 and 12: every payment provider sits behind this interface. Changing provider = configuration.
 */
interface PaymentGateway
{
    public function name(): string;

    /** @throws GatewayException */
    public function createCheckout(CheckoutRequest $request): CheckoutSession;

    /**
     * Server-side status check, mandatory before marking an invoice paid (CDC 12.2).
     *
     * @throws GatewayException
     */
    public function verify(string $providerPaymentId): VerificationResult;

    /**
     * Status of a hosted checkout session, used to learn the payment id when no webhook arrived yet.
     *
     * @throws GatewayException
     */
    public function sessionStatus(string $sessionId): VerificationResult;

    /**
     * Validates the signature on the raw body and extracts the event; returns null when the signature is invalid.
     *
     * @param  array<string, string|null>  $headers  lower-case header names
     */
    public function parseWebhook(string $rawBody, array $headers): ?WebhookEvent;

    /** @throws GatewayException */
    public function refund(string $providerPaymentId, int $amount): void;
}
