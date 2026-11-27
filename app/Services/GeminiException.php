<?php

namespace App\Services;

use RuntimeException;

class GeminiException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly int $statusCode = 0,
        public readonly ?string $errorCode = null,
    ) {
        parent::__construct($message, $statusCode);
    }

    public function isQuotaOrTransient(): bool
    {
        return in_array($this->statusCode, [429, 500, 502, 503, 504], true)
            || in_array($this->errorCode, ['too_many_requests', 'service_unavailable', 'resource_exhausted'], true);
    }
}
