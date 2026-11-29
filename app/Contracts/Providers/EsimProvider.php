<?php

namespace App\Contracts\Providers;

interface EsimProvider
{
    /**
     * @param  array<string, mixed>  $order
     * @return array{provider_order_id:string,activation_code:?string}
     */
    public function deliver(array $order): array;

    /**
     * @return array{used_bytes:int,total_bytes:int}
     */
    public function usage(string $providerOrderId): array;
}
