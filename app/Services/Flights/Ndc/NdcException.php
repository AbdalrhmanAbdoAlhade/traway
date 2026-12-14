<?php

namespace App\Services\Flights\Ndc;

use RuntimeException;

class NdcException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly string $endpoint,
        public readonly ?int $httpStatus = null,
        public readonly ?array $providerBody = null,
        public readonly ?string $correlationId = null,
    ) {
        parent::__construct($message, $httpStatus ?? 0);
    }

    /** 401/403 = مفتاح غلط أو IP مش في الـ whitelist. */
    public function isAuthError(): bool
    {
        return in_array($this->httpStatus, [401, 403], true);
    }

    /** المزوّد رفض الطلب بسبب بيانات (validation) ومش مشكلة اتصال. */
    public function isClientError(): bool
    {
        return $this->httpStatus !== null && $this->httpStatus >= 400 && $this->httpStatus < 500;
    }
}