<?php

namespace App\Services\Providers;

use App\Contracts\Providers\MessageProvider;
use App\Exceptions\ProviderUnavailableException;

class NullMessageProvider implements MessageProvider
{
    public function send(string $channel, string $to, string $body, array $payload = []): void
    {
        throw new ProviderUnavailableException(
            ucfirst($channel).' messaging is unavailable until a provider is connected.',
            'messaging',
        );
    }
}
