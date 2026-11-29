<?php

namespace App\Services\Payments;

use App\Exceptions\ProviderUnavailableException;
use App\Models\Payment;
use App\Models\Refund;

/**
 * The default adapter while no provider contract exists. It never pretends to
 * succeed: every call is rejected with a clear "unavailable" error.
 */
class NullPaymentGateway implements PaymentGateway
{
    public function driver(): string
    {
        return 'null';
    }

    public function isConfigured(): bool
    {
        return false;
    }

    public function createIntent(Payment $payment, array $options = []): array
    {
        throw new ProviderUnavailableException(
            'Online card payments are not connected yet. The booking stays pending until a payment provider is configured.',
            'payments',
        );
    }

    public function refund(Refund $refund): array
    {
        throw new ProviderUnavailableException(
            'Online refunds are not connected yet. An operator must complete the refund manually.',
            'payments',
        );
    }

    public function verifyWebhook(string $payload, ?string $signature): bool
    {
        return false;
    }
}
