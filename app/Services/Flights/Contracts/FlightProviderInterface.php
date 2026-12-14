<?php

namespace App\Services\Flights\Contracts;

use App\Models\FlightBooking;

interface FlightProviderInterface
{
    public function getAvailableOffers(array $payload): array;

    public function fareConfirmOffer(string $offerId, ?FlightBooking $booking = null): array;

    public function getOfferAvailableBundles(string $offerId, ?FlightBooking $booking = null): array;

    public function addPassengersDetails(string $offerId, array $passengers, ?FlightBooking $booking = null): array;

    public function bookAndPay(string $offerId, array $selectedBundles, ?FlightBooking $booking = null): array;

    public function hold(string $offerId, array $selectedBundles, ?FlightBooking $booking = null): array;

    public function retrieve(array $criteria, ?FlightBooking $booking = null): array;

    public function void(string $ndcBookingReference, ?FlightBooking $booking = null): array;

    public function agencyBalance(): array;
}