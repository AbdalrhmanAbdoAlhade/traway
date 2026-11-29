<?php

namespace App\Contracts\Providers;

interface PassportOcrProvider
{
    /**
     * @return array{number:?string,expires_at:?string,nationality:?string}
     */
    public function extract(string $path): array;
}
