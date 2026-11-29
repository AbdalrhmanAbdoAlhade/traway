<?php

namespace App\Services\Providers;

use App\Contracts\Providers\PassportOcrProvider;
use App\Exceptions\ProviderUnavailableException;

class NullPassportOcrProvider implements PassportOcrProvider
{
    public function extract(string $path): array
    {
        throw new ProviderUnavailableException(
            'Passport OCR is unavailable until an OCR provider is connected.',
            'ocr',
        );
    }
}
