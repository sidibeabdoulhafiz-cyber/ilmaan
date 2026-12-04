<?php

namespace App\Services\Payments;

use Illuminate\Support\Carbon;

final readonly class CheckoutSession
{
    public function __construct(
        public string $sessionId,
        public string $checkoutUrl,
        public ?Carbon $expiresAt = null,
        public ?string $paymentId = null,
    ) {}
}
