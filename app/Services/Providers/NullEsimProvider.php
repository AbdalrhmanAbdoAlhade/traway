<?php

namespace App\Services\Providers;

use App\Contracts\Providers\EsimProvider;
use App\Exceptions\ProviderUnavailableException;

class NullEsimProvider implements EsimProvider
{
    public function deliver(array $order): array
    {
        throw new ProviderUnavailableException(
            'eSIM delivery is unavailable until an eSIM provider is connected.',
            'esim',
        );
    }

    public function usage(string $providerOrderId): array
    {
        throw new ProviderUnavailableException(
            'eSIM usage is unavailable until an eSIM provider is connected.',
            'esim',
        );
    }
}
