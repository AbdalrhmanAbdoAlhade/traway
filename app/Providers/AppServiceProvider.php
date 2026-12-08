<?php

namespace App\Providers;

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

        /**
         * خريطة الأنواع البوليمورفية.
         *
         * تستخدم في:
         *  - promotables (Promotion ↔ Trip/HotelProfile/FeaturedPackage/EsimPackage)
         *  - favorites (Customer ↔ Trip/HotelProfile/VisaCountry)
         *  - support_tickets.related (HotelBooking/FlightBooking/Booking/VisaRequest/EsimOrder)
         *  - customer_notifications.notifiable
         *
         * ملاحظة: العلاقات القديمة تستخدم أسماء كلاسات كاملة في favoritable_type
         * ولذلك نترك `enforceMorphMap` معطّل تجنباً لكسر البيانات الحالية،
         * ونكتفي بتسجيل الخريطة للعلاقات الجديدة فقط (promotables).
         */
        Relation::morphMap([
            // Travel entities (used by promotables pivot)
            'trip'    => \App\Models\Trip::class,
            'hotel'   => \App\Models\HotelProfile::class,
            'package' => \App\Models\FeaturedPackage::class,
            'esim'    => \App\Models\EsimPackage::class,
        ]);
    }
}
