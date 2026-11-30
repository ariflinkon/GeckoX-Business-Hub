<?php

namespace App\Services;

use RuntimeException;
use Throwable;

class StoreApiException extends RuntimeException
{
    public function __construct(public string $errorCode, string $message, public int $status = 0, ?Throwable $previous = null, public array $details = [])
    {
        parent::__construct($message, 0, $previous);
    }

    /** Worth retrying later with the same body (orders are idempotent). */
    public function retryable(): bool
    {
        return in_array($this->errorCode, ['NETWORK', 'BAD_RESPONSE', 'SERVER_ERROR', 'RATE_LIMITED', 'BAD_TIMESTAMP'], true) || $this->status >= 500;
    }
}
