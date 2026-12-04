<?php

namespace App\Services\Payments;

final readonly class CheckoutRequest
{
    /** @param  array<string, string>  $metadata */
    public function __construct(
        public int $amount,
        public string $currency,
        public string $customerEmail,
        public string $customerName,
        public ?string $customerPhone,
        public string $description,
        public string $returnUrl,
        public array $metadata,
        public string $idempotencyKey,
    ) {}

    /** Amounts are sent as decimal strings, never floats. */
    public function decimalAmount(): string
    {
        return number_format($this->amount, 2, '.', '');
    }
}
