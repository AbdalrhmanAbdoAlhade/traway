<?php

namespace App\Services\Flights\Ndc;

final class PayloadRedactor
{
    /** مفاتيح (lowercase) قيمتها تتحجب بالكامل. */
    private const SENSITIVE = [
        'documentnumber', 'phonenumber', 'email', 'line1', 'line2',
        'birthdate', 'expirationdate', 'issuancedate', 'citycode',
        'ocp-apim-subscription-key', 'leadpassengerlastname', 'bookingtoken',
    ];

    public static function redact(mixed $data): mixed
    {
        if (! is_array($data)) {
            return $data;
        }

        $out = [];
        foreach ($data as $key => $value) {
            if (is_string($key) && in_array(strtolower($key), self::SENSITIVE, true) && ! is_array($value)) {
                $out[$key] = '***';
                continue;
            }

            $out[$key] = self::redact($value);
        }

        return $out;
    }
}