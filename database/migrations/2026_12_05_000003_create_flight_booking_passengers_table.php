<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ركاب حجز الطيران (AddPassengersDetails) + أرقام التذاكر بعد الإصدار.
 * doc_number نص طويل لأن الموديل سيشفّره (cast: encrypted) — رقم جواز سفر.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('flight_booking_passengers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('flight_booking_id')->constrained('flight_bookings')->cascadeOnDelete();
            $table->foreignId('customer_traveler_id')->nullable()->constrained('customer_travelers')->nullOnDelete();

            $table->string('pax_ref', 10);                                  // Pax1, Pax2 ...
            $table->string('passenger_type_code', 3);                       // ADT | CHD | INF
            $table->string('title', 10);                                    // MR | MS | MRS | Miss | Mstr | Infant
            $table->string('gender', 10);                                   // Male | Female
            $table->string('first_name', 80);
            $table->string('middle_name', 80)->nullable();
            $table->string('last_name', 80);
            $table->date('birth_date');
            $table->string('nationality_country_code', 3);
            $table->string('residence_country_code', 3)->nullable();

            // الرضيع يشير للبالغ المسؤول عنه (INF → ADT)
            $table->foreignId('parent_passenger_id')->nullable()->constrained('flight_booking_passengers')->nullOnDelete();

            // وثيقة السفر (إلزامية للرحلات الدولية)
            $table->string('doc_type', 20)->nullable();                     // Passport
            $table->text('doc_number')->nullable();                         // مشفّر
            $table->date('doc_expiration_date')->nullable();
            $table->date('doc_issuance_date')->nullable();
            $table->string('doc_birth_country_code', 3)->nullable();
            $table->string('doc_nationality_country_code', 3)->nullable();
            $table->string('doc_issuance_country_code', 3)->nullable();

            // التواصل
            $table->string('contact_email', 190);
            $table->string('phone_dialing_code', 6)->nullable();            // +20
            $table->string('phone_number', 20);                             // أرقام فقط 7-15
            $table->string('phone_type', 20)->default('Mobile');
            $table->string('address_country_code', 3)->nullable();
            $table->string('address_city_code', 30)->nullable();
            $table->string('address_line1', 190)->nullable();
            $table->string('address_line2', 190)->nullable();

            // بعد الإصدار
            $table->string('ticket_number', 30)->nullable()->index();
            $table->string('ticket_carrier_code', 3)->nullable();

            $table->timestamps();

            $table->unique(['flight_booking_id', 'pax_ref'], 'fb_passengers_unique');
            $table->index(['flight_booking_id', 'passenger_type_code'], 'fb_passengers_type_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('flight_booking_passengers');
    }
};