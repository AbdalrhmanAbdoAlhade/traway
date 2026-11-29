<?php

namespace App\Contracts\Providers;

interface FlightProvider
{
    /**
     * @param  array<string, mixed>  $criteria
     * @return array<int, array<string, mixed>>
     */
    public function search(array $criteria): array;

    /**
     * @param  array<string, mixed>  $offer
     * @return array<int, array<string, mixed>>
     */
    public function seatMap(array $offer): array;

    /**
     * @param  array<string, mixed>  $offer
     * @param  array<int, array<string, mixed>>  $items
     * @return array<string, mixed>
     */
    public function addAncillaries(array $offer, array $items): array;

    /**
     * @param  array<string, mixed>  $booking
     * @param  array<string, mixed>  $replacement
     * @return array<string, mixed>
     */
    public function change(array $booking, array $replacement): array;

    /**
     * @return array{ticket_url:?string,wallet_url:?string}
     */
    public function ticket(string $providerBookingId): array;
}
