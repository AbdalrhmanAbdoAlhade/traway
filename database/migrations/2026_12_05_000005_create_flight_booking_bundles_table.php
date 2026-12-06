<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * الباقات المختارة لكل رحلة (selectedBundles).
 * إلزامية عندما يكون haveBundles = true: باقة واحدة لكل journey لها باقات.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('flight_booking_bundles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('flight_booking_id')->constrained('flight_bookings')->cascadeOnDelete();

            $table->unsignedTinyInteger('journey_index')->default(0);
            $table->string('provider_journey_key', 255);                    // journeyKey في الطلب
            $table->string('bundle_code', 30);                              // selectedBundleCode
            $table->string('bundle_name', 100)->nullable();
            $table->json('included_services')->nullable();                  // ["7 KG carry on baggage", ...]
            $table->json('bundle_prices')->nullable();                      // [{passengerTypeCode, totalAmount, taxesAmount, feeAmount}]
            $table->char('currency', 3)->default('EGP');
            $table->decimal('total_amount', 14, 3)->default(0);

            $table->timestamps();

            $table->unique(['flight_booking_id', 'journey_index'], 'fb_bundles_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('flight_booking_bundles');
    }
};