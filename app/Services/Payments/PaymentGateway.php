<?php

namespace App\Services\Payments;

use App\Models\Payment;
use App\Models\Refund;

/**
 * Contract every payment provider adapter must implement.
 *
 * An adapter may never fabricate a provider reference or report a capture that
 * the provider did not confirm. When credentials are absent it must throw
 * ProviderUnavailableException so the API can return an honest pending state.
 */
interface PaymentGateway
{
    public function driver(): string;

    public function isConfigured(): bool;

    /**
     * Create (or retrieve) the provider-side payment intent.
     *
     * @param  array<string, mixed>  $options
     * @return array{provider_reference: string, client_secret?: ?string, status: string, metadata?: array<string, mixed>}
     */
    public function createIntent(Payment $payment, array $options = []): array;

    /**
     * Ask the provider to refund a captured payment.
     *
     * @return array{provider_refund_id: string, status: string, fee_cents?: ?int}
     */
    public function refund(Refund $refund): array;

    /**
     * Validate an inbound webhook signature. Return false when it cannot be
     * verified; the caller records the event as rejected and does nothing else.
     */
    public function verifyWebhook(string $payload, ?string $signature): bool;
}
