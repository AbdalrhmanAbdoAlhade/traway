<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * تفصيل السعر لكل نوع راكب (passengerFareBreakdown) بعملة المزوّد.
 * الأسعار decimal(14,3) لأن المزوّد يرجع 3 خانات عشرية.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('flight_booking_fares', function (Blueprint $table) {
            $table->id();
            $table->foreignId('flight_booking_id')->constrained('flight_bookings')->cascadeOnDelete();

            $table->string('passenger_type_code', 3);                       // ADT | CHD | INF
            $table->unsignedTinyInteger('number_of_passengers');
            $table->char('currency', 3)->default('EGP');

            $table->decimal('total_amount', 14, 3)->default(0);
            $table->decimal('base_amount', 14, 3)->default(0);
            $table->decimal('taxes_amount', 14, 3)->default(0);
            $table->decimal('discount_amount', 14, 3)->default(0);
            $table->decimal('before_discount_amount', 14, 3)->default(0);
            $table->decimal('service_charge_amount', 14, 3)->default(0);    // رسوم Wonder Travel
            $table->json('taxes_and_fees')->nullable();                     // [{code, measure, amount}]

            $table->timestamps();

            $table->unique(['flight_booking_id', 'passenger_type_code'], 'fb_fares_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('flight_booking_fares');
    }
};