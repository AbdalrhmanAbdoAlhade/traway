<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * سجل فني لمكالمات NDC API (مش Audit Log للمستخدمين).
 * مطلوب لأن الدعم عند Wonder Travel بيطلب Offer ID و Booking Reference و correlationId والتوقيت،
 * ولأن نتايج الـ test cases في الـ certification لازم تتبعت لهم.
 * الـ payloads تُخزَّن بعد إخفاء بيانات الجوازات والتليفونات، وتُحذف دوريًا (retention).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('flight_api_calls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('flight_booking_id')->nullable()->constrained('flight_bookings')->nullOnDelete();

            $table->string('endpoint', 60)->index();                        // GetAvailableOffers, BookAndPay, ...
            $table->string('environment', 12)->default('sandbox');          // sandbox | production
            $table->unsignedSmallInteger('http_status')->nullable();
            $table->string('correlation_id', 64)->nullable()->index();
            $table->string('ndc_booking_reference', 60)->nullable()->index();
            $table->unsignedInteger('duration_ms')->nullable();
            $table->json('request_payload')->nullable();
            $table->json('response_payload')->nullable();
            $table->string('error_message', 500)->nullable();

            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('flight_api_calls');
    }
};