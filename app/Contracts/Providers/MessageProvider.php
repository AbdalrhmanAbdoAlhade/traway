<?php

namespace App\Contracts\Providers;

interface MessageProvider
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function send(string $channel, string $to, string $body, array $payload = []): void;
}
