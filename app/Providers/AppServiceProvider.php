<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(
    \App\Services\Flights\Contracts\FlightProviderInterface::class,
    \App\Services\Flights\Ndc\NdcClient::class,
);
      
    }

    /**
     * Bootstrap any application services.
     */
       public function boot(): void
    {
        \App\Models\Customer::observe(\App\Observers\CustomerObserver::class);
    }
}
