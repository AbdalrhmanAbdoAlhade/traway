<?php

namespace App\Services\Providers;

use App\Contracts\Providers\BankTransferProvider;
use App\Exceptions\ProviderUnavailableException;

class NullBankTransferProvider implements BankTransferProvider
{
    public function submit(array $transfer): array
    {
        throw new ProviderUnavailableException(
            'Bank transfer execution is unavailable until a bank provider is connected.',
            'bank_transfer',
        );
    }
}
