<?php

namespace App\Services\Payments;

use RuntimeException;

/** Provider error. Its message stays in the logs; clients see a generic French message. */
class GatewayException extends RuntimeException
{
    public function __construct(string $message, public readonly ?int $httpStatus = null)
    {
        parent::__construct($message);
    }

    public function isRetryable(): bool
    {
        return $this->httpStatus === 429 || $this->httpStatus === null || $this->httpStatus >= 500;
    }
}
