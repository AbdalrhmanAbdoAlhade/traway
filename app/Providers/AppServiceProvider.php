<?php

namespace App\Providers;

use App\Models\Flight;
use App\Models\Hotel;
use App\Models\FeaturedPackage;
use App\Models\Customer;
use App\Models\Booking;
use App\Models\HotelBooking;
use App\Models\FlightBooking;
use App\Models\VisaRequest;
use App\Models\EsimOrder;
use App\Observers\CustomerObserver;
use App\Observers\CustomerStatsObserver;
use Illuminate\Support\ServiceProvider;
use Illuminate\Database\Eloquent\Relations\Relation;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(
            \App\Services\Flights\Contracts\FlightProviderInterface::class,
            \App\Services\Flights\Ndc\NdcClient::class
        );
    }

    public function boot(): void
    {
        Customer::observe(CustomerObserver::class);

        foreach ([
            Booking::class,
            HotelBooking::class,
            FlightBooking::class,
            VisaRequest::class,
            EsimOrder::class,
        ] as $model) {
            $model::observe(CustomerStatsObserver::class);
        }

       Relation::enforceMorphMap([
    // Sanctum authentication
    'user'     => \App\Models\User::class,
    'customer' => \App\Models\Customer::class,

    // Travel entities
    'flight'   => Flight::class,
    'hotel'    => Hotel::class,
    'package'  => FeaturedPackage::class,
]);
    }
}