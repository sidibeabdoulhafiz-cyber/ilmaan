<?php

namespace App\Services\Payments;

use App\Enums\PaymentStatus;

final readonly class VerificationResult
{
    public function __construct(
        public PaymentStatus $status,
        public ?string $paymentId = null,
        public ?string $charged = null,
        public ?string $netAmount = null,
        public ?string $fee = null,
        public ?string $currency = null,
    ) {}
}
