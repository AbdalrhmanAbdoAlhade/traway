<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * توسعة flight_bookings لربط NDC (Wonder Travel).
 * الحجوزات اليدوية القديمة تبقى كما هي (source = manual).
 * amount الموجود = سعر البيع بالدولار للعميل، وأسعار المزوّد بالجنيه في أعمدة provider_*.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('flight_bookings', function (Blueprint $table) {
            $table->string('source', 20)->default('manual')->index();            // manual | ndc
            $table->string('provider', 30)->nullable();                           // ndc_eg

            // مراجع المزوّد
            $table->string('ndc_booking_reference', 60)->nullable()->unique();    // NDCEG-BR-...
            $table->string('airline_pnr', 20)->nullable()->index();
            $table->string('gds_pnr', 20)->nullable();
            $table->string('provider_order_status', 20)->nullable()->index();     // NotBooked | OnHold | Booked | Cancelled | BookingFailed
            $table->text('provider_offer_id')->nullable();                         // يتغيّر في كل خطوة (FareConfirm ثم AddPassengers)
            $table->timestamp('offer_expires_at')->nullable();                     // الـ session = 15 دقيقة

            // الرحلة
            $table->string('trip_type', 15)->nullable();                           // one_way | round_trip | multi_city
            $table->char('origin_code', 3)->nullable();
            $table->char('destination_code', 3)->nullable();
            $table->date('return_date')->nullable();
            $table->string('cabin_code', 20)->nullable();
            $table->string('refundability', 20)->nullable();                       // Refundable | NotRefundable | UnKnown

            // الـ Hold (اختياري، يتحكم فيه flights.hold_enabled)
            $table->boolean('can_be_held')->default(false);
            $table->timestamp('hold_expires_at')->nullable()->index();

            // الأسعار عند المزوّد (EGP) وسعر الصرف المستخدم لحظة الحجز
            $table->char('provider_currency', 3)->nullable();
            $table->decimal('provider_total_amount', 14, 3)->nullable();
            $table->decimal('provider_base_amount', 14, 3)->nullable();
            $table->decimal('provider_taxes_amount', 14, 3)->nullable();
            $table->decimal('provider_service_charge_amount', 14, 3)->nullable();
            $table->decimal('exchange_rate', 18, 8)->nullable();                   // 1 EGP = ? USD
            $table->decimal('markup_amount', 10, 2)->nullable();                   // هامش Traway بالدولار

            // دورة الحياة
            $table->timestamp('ticketed_at')->nullable();
            $table->timestamp('voided_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->string('failure_reason', 500)->nullable();

            // لقطة من FareConfirm (price classes + baggage) للعرض
            $table->json('fare_snapshot')->nullable();

            $table->index(['origin_code', 'destination_code'], 'flight_bookings_route_index');
        });
    }

    public function down(): void
    {
        Schema::table('flight_bookings', function (Blueprint $table) {
            $table->dropIndex('flight_bookings_route_index');
            $table->dropIndex(['source']);
            $table->dropUnique(['ndc_booking_reference']);
            $table->dropIndex(['airline_pnr']);
            $table->dropIndex(['provider_order_status']);
            $table->dropIndex(['hold_expires_at']);

            $table->dropColumn([
                'source', 'provider',
                'ndc_booking_reference', 'airline_pnr', 'gds_pnr', 'provider_order_status',
                'provider_offer_id', 'offer_expires_at',
                'trip_type', 'origin_code', 'destination_code', 'return_date', 'cabin_code', 'refundability',
                'can_be_held', 'hold_expires_at',
                'provider_currency', 'provider_total_amount', 'provider_base_amount',
                'provider_taxes_amount', 'provider_service_charge_amount', 'exchange_rate', 'markup_amount',
                'ticketed_at', 'voided_at', 'failed_at', 'failure_reason',
                'fare_snapshot',
            ]);
        });
    }
};