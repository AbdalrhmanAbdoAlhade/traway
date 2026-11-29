<?php

namespace App\Providers;

use App\Contracts\Providers\BankTransferProvider;
use App\Contracts\Providers\EsimProvider;
use App\Contracts\Providers\FlightProvider;
use App\Contracts\Providers\MessageProvider;
use App\Contracts\Providers\PassportOcrProvider;
use App\Models\Booking;
use App\Models\EsimPackage;
use App\Models\Hotel;
use App\Models\PayoutRequest;
use App\Models\Refund;
use App\Models\Tour;
use App\Models\VisaApplication;
use App\Models\VisaOffering;
use App\Services\Authorization\TenantResolver;
use App\Services\Providers\NullBankTransferProvider;
use App\Services\Providers\NullEsimProvider;
use App\Services\Providers\NullFlightProvider;
use App\Services\Providers\NullMessageProvider;
use App\Services\Providers\NullPassportOcrProvider;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Scoped (not singleton): each request resolves its own tenant context
        // and cannot inherit a previous request's memoized membership.
        $this->app->scoped(TenantResolver::class);

        // No external provider contract is connected yet. These bindings keep
        // the seams real while every call returns an honest 503.
        $this->app->bind(FlightProvider::class, NullFlightProvider::class);
        $this->app->bind(EsimProvider::class, NullEsimProvider::class);
        $this->app->bind(PassportOcrProvider::class, NullPassportOcrProvider::class);
        $this->app->bind(MessageProvider::class, NullMessageProvider::class);
        $this->app->bind(BankTransferProvider::class, NullBankTransferProvider::class);
    }

    public function boot(): void
    {
        Relation::morphMap([
            'booking' => Booking::class,
            'visa_application' => VisaApplication::class,
            'refund' => Refund::class,
            'payout_request' => PayoutRequest::class,
            'tour' => Tour::class,
            'hotel' => Hotel::class,
            'esim_package' => EsimPackage::class,
            'visa_offering' => VisaOffering::class,
        ]);
    }
}
