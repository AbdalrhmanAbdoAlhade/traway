<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Raised when an external provider is not configured or is temporarily
 * unavailable. The API must never translate this into a fake success.
 */
class ProviderUnavailableException extends RuntimeException
{
    public function __construct(
        string $message = 'This provider is not configured yet.',
        public readonly string $provider = 'unknown',
    ) {
        parent::__construct($message);
    }
}
