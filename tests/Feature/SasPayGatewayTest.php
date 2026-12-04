<?php

use App\Enums\PaymentStatus;
use App\Services\Payments\CheckoutRequest;
use App\Services\Payments\GatewayException;
use App\Services\Payments\SasPayGateway;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

function saspay(): SasPayGateway
{
    return new SasPayGateway('https://sandbox-api.saspay.me/api/v1', 'sk_test_abc', 'whsec_test');
}

it('creates a hosted checkout with a decimal amount, the bearer key and an idempotency key', function () {
    Http::fake(['*/checkout-sessions/' => Http::response([
        'id' => 'c9a17e2c', 'checkout_url' => 'https://pay.saspay.me/checkout/kZ2', 'status' => 'PENDING', 'expires_at' => null,
    ], 201)]);

    $session = saspay()->createCheckout(new CheckoutRequest(150000, 'XOF', 'a@b.ci', 'Awa', null, 'Facture FAC-2026-0001', 'https://ilmaan.test/retour', ['invoice' => 'FAC-2026-0001'], 'key-123'));

    expect($session->sessionId)->toBe('c9a17e2c')->and($session->checkoutUrl)->toBe('https://pay.saspay.me/checkout/kZ2');
    Http::assertSent(fn (Request $r) => $r->url() === 'https://sandbox-api.saspay.me/api/v1/checkout-sessions/'
        && $r->hasHeader('Authorization', 'Bearer sk_test_abc')
        && $r->hasHeader('Idempotency-Key', 'key-123')
        && $r['amount'] === '150000.00'
        && $r['currency'] === 'XOF'
        && ! array_key_exists('customer_phone', $r->data()));
});

it('confirms a paid session only through the payment verification endpoint', function () {
    Http::fake([
        '*/checkout-sessions/c9a/status/' => Http::response(['id' => 'c9a', 'status' => 'PAID', 'transaction_id' => 'tx1', 'transaction_status' => 'SUCCESS']),
        '*/payments/tx1/verify/' => Http::response(['id' => 'tx1', 'status' => 'SUCCESS', 'requested_amount' => '2500.00', 'debited_amount' => '2537.50', 'net_amount' => '2500.00', 'client_fee' => '37.50', 'currency' => 'XOF']),
    ]);

    $result = saspay()->sessionStatus('c9a');

    expect($result->status)->toBe(PaymentStatus::Success)
        ->and($result->paymentId)->toBe('tx1')
        ->and($result->charged)->toBe('2537.50')
        ->and($result->netAmount)->toBe('2500.00');
});

it('raises a retryable error on 429 and a final one on 401', function () {
    Http::fake(['*/payments/a/verify/' => Http::response([], 429), '*/payments/b/verify/' => Http::response([], 401)]);

    expect(fn () => saspay()->verify('a'))->toThrow(fn (GatewayException $e) => expect($e->isRetryable())->toBeTrue());
    expect(fn () => saspay()->verify('b'))->toThrow(fn (GatewayException $e) => expect($e->isRetryable())->toBeFalse());
});

it('verifies the webhook signature on the raw body within 300 seconds', function () {
    $raw = '{"event":"transaction.success","data":{"id":"tx1"}}';
    $ts = (string) time();
    $sig = hash_hmac('sha256', $ts.'.'.$raw, 'whsec_test');

    expect(saspay()->parseWebhook($raw, ['x-webhook-signature' => $sig, 'x-webhook-timestamp' => $ts])?->paymentId)->toBe('tx1')
        ->and(saspay()->parseWebhook($raw.' ', ['x-webhook-signature' => $sig, 'x-webhook-timestamp' => $ts]))->toBeNull()
        ->and(saspay()->parseWebhook($raw, ['x-webhook-signature' => $sig, 'x-webhook-timestamp' => (string) (time() - 400)]))->toBeNull();
});
