<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * قطاعات الرحلة (journeys → segments) كما ترجع من GetAvailableOffers / FareConfirmOffer.
 * journey_index: 0 = ذهاب، 1 = عودة، ... (multi-city).
 * أوقات الإقلاع والوصول بتوقيت المطار المحلي (الـ API لا يرجع timezone).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('flight_booking_segments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('flight_booking_id')->constrained('flight_bookings')->cascadeOnDelete();

            $table->unsignedTinyInteger('journey_index')->default(0);
            $table->unsignedTinyInteger('segment_index')->default(0);
            $table->string('provider_journey_key', 255)->nullable();   // مطلوب في selectedBundles.journeyKey
            $table->string('provider_segment_key', 255)->nullable();

            $table->char('origin', 3);
            $table->char('destination', 3);
            $table->dateTime('departure_at');
            $table->dateTime('arrival_at');
            $table->string('departure_terminal', 10)->nullable();
            $table->string('arrival_terminal', 10)->nullable();
            $table->unsignedSmallInteger('flight_time_minutes')->nullable();
            $table->string('equipment', 10)->nullable();

            $table->string('operating_carrier_code', 3);
            $table->string('operating_flight_number', 10);
            $table->string('marketing_carrier_code', 3);
            $table->string('marketing_flight_number', 10);

            $table->string('cabin_code', 20)->nullable();
            $table->string('rbd', 5)->nullable();
            $table->string('price_class_name', 100)->nullable();
            $table->string('fare_basis_code', 30)->nullable();
            $table->string('fare_type', 30)->nullable();               // PublicFare | PrivateFare
            $table->json('rules_and_penalties')->nullable();
            $table->text('carry_on_baggage')->nullable();
            $table->text('check_in_baggage')->nullable();

            $table->timestamps();

            $table->unique(['flight_booking_id', 'journey_index', 'segment_index'], 'fb_segments_unique');
            $table->index('departure_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('flight_booking_segments');
    }
};