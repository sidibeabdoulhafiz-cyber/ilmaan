<?php

namespace App\Services\Payments;

final readonly class FakeWebhook
{
    /** @param  array<string, string>  $headers */
    public function __construct(
        public string $body,
        public array $headers,
        public string $returnUrl,
        public bool $success,
    ) {}
}
