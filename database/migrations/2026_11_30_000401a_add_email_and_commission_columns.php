<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ميجرايشن تكميلي — بيضيف أعمدة email لربط الـ Customer بكل خدمات المنصة،
 * و commission_amount للجداول الناقصة (bookings / hotel_bookings)
 * عشان حسابات المالية والعمولات تشتغل صح.
 */
return new class extends Migration
{
    public function up(): void
    {
        // 1) flight_bookings — إضافة client_email
        Schema::table('flight_bookings', function (Blueprint $table) {
            $table->string('client_email', 190)->nullable()->after('client_phone')->index();
        });

        // 2) hotel_bookings — إضافة guest_email + commission_amount
        Schema::table('hotel_bookings', function (Blueprint $table) {
            $table->string('guest_email', 190)->nullable()->after('guest_phone')->index();
            $table->decimal('commission_amount', 10, 2)->nullable()->after('total_amount');
        });

        // 3) visa_requests — إضافة client_email
        Schema::table('visa_requests', function (Blueprint $table) {
            $table->string('client_email', 190)->nullable()->after('client_name')->index();
        });

        // 4) esim_orders — إضافة client_email
        Schema::table('esim_orders', function (Blueprint $table) {
            $table->string('client_email', 190)->nullable()->after('client_name')->index();
        });

        // 5) bookings (trip) — إضافة commission_amount (ناقص رغم استخدامه في AdminDashboardService)
        Schema::table('bookings', function (Blueprint $table) {
            $table->decimal('commission_amount', 10, 2)->nullable()->after('total_amount');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn('commission_amount');
        });
        Schema::table('esim_orders', function (Blueprint $table) {
            $table->dropIndex(['esim_orders_client_email_index']);
            $table->dropColumn('client_email');
        });
        Schema::table('visa_requests', function (Blueprint $table) {
            $table->dropIndex(['visa_requests_client_email_index']);
            $table->dropColumn('client_email');
        });
        Schema::table('hotel_bookings', function (Blueprint $table) {
            $table->dropColumn('commission_amount');
            $table->dropIndex(['hotel_bookings_guest_email_index']);
            $table->dropColumn('guest_email');
        });
        Schema::table('flight_bookings', function (Blueprint $table) {
            $table->dropIndex(['flight_bookings_client_email_index']);
            $table->dropColumn('client_email');
        });
    }
};
