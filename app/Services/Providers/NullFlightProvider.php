<?php

namespace App\Services\Providers;

use App\Contracts\Providers\FlightProvider;
use App\Exceptions\ProviderUnavailableException;

class NullFlightProvider implements FlightProvider
{
    public function search(array $criteria): array
    {
        throw new ProviderUnavailableException(
            'Flight search is unavailable until a flight provider is connected.',
            'flights',
        );
    }

    public function seatMap(array $offer): array
    {
        throw new ProviderUnavailableException('Flight seat maps are unavailable until a flight provider is connected.', 'flights');
    }

    public function addAncillaries(array $offer, array $items): array
    {
        throw new ProviderUnavailableException('Flight baggage is unavailable until a flight provider is connected.', 'flights');
    }

    public function change(array $booking, array $replacement): array
    {
        throw new ProviderUnavailableException('Flight changes are unavailable until a flight provider is connected.', 'flights');
    }

    public function ticket(string $providerBookingId): array
    {
        throw new ProviderUnavailableException('Flight tickets are unavailable until a flight provider is connected.', 'flights');
    }
}
