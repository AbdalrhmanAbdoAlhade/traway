<?php

namespace App\Services\Payments;

use App\Exceptions\ProviderUnavailableException;

class PaymentGatewayManager
{
    /** @var array<string, PaymentGateway> */
    private array $resolved = [];

    public function gateway(?string $driver = null): PaymentGateway
    {
        $driver ??= (string) config('services.payments.driver', 'null');

        return $this->resolved[$driver] ??= match ($driver) {
            'null' => new NullPaymentGateway,
            default => throw new ProviderUnavailableException(
                "The payment driver [{$driver}] is not implemented.",
                'payments',
            ),
        };
    }

    public function isAvailable(?string $driver = null): bool
    {
        try {
            return $this->gateway($driver)->isConfigured();
        } catch (ProviderUnavailableException) {
            return false;
        }
    }
}
