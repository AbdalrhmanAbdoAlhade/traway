<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * The fresh quote differs from the snapshot the customer saw. The checkout
 * session is moved to `price_changed` and the customer must accept explicitly.
 */
class PriceChangedException extends RuntimeException
{
    public function __construct(
        public readonly int $quotedTotalCents,
        public readonly int $revalidatedTotalCents,
    ) {
        parent::__construct('The price has changed. Please review and accept the new total.');
    }
}
