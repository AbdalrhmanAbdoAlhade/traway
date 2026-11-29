<?php

namespace App\Contracts\Providers;

interface BankTransferProvider
{
    /**
     * @param  array<string, mixed>  $transfer
     * @return array{reference:string,status:string}
     */
    public function submit(array $transfer): array;
}
