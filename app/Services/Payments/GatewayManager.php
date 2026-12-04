<?php

namespace App\Services\Payments;

use App\Contracts\PaymentGateway;
use InvalidArgumentException;

class GatewayManager
{
    /** @var array<string, PaymentGateway> */
    private array $resolved = [];

    public function default(): PaymentGateway
    {
        return $this->get((string) config('payments.default'));
    }

    public function get(string $name): PaymentGateway
    {
        return $this->resolved[$name] ??= match ($name) {
            'fake' => $this->fake(),
            'saspay' => new SasPayGateway(
                baseUrl: (string) config('payments.saspay.base_url'),
                apiKey: (string) config('payments.saspay.api_key'),
                webhookSecret: (string) config('payments.saspay.webhook_secret'),
                timeout: (int) config('payments.saspay.timeout'),
            ),
            default => throw new InvalidArgumentException('Unknown payment gateway '.$name),
        };
    }

    private function fake(): FakeGateway
    {
        if (app()->isProduction()) {
            throw new InvalidArgumentException('The sandbox gateway is disabled in production.');
        }

        return new FakeGateway((string) config('payments.fake.webhook_secret'));
    }
}
