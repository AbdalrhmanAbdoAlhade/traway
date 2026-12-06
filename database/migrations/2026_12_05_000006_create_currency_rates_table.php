<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * أسعار الصرف (المزوّد بالجنيه، Traway بالدولار).
 * السعر النشط الأحدث يُستخدم عند الحجز ويُنسخ في flight_bookings.exchange_rate
 * عشان أي حجز يبقى قابل للتتبع حتى لو السعر اتغيّر بعدين.
 * rate = كم quote_currency يساوي وحدة واحدة من base_currency (1 EGP = 0.0xxx USD).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('currency_rates', function (Blueprint $table) {
            $table->id();
            $table->char('base_currency', 3);                               // EGP
            $table->char('quote_currency', 3);                              // USD
            $table->decimal('rate', 18, 8);
            $table->boolean('is_active')->default(true);
            $table->timestamp('effective_from')->useCurrent();
            $table->string('note', 190)->nullable();
            $table->timestamps();

            $table->index(['base_currency', 'quote_currency', 'is_active', 'effective_from'], 'currency_rates_lookup');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('currency_rates');
    }
};