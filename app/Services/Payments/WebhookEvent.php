<?php

namespace App\Services\Payments;

final readonly class WebhookEvent
{
    public function __construct(
        public string $event,
        public string $eventKey,
        public ?string $paymentId,
        public ?string $sessionId,
        public ?string $invoiceReference,
    ) {}
}
