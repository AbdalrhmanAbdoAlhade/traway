<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            if (! Schema::hasColumn('users', 'gender')) {
                $table->string('gender', 20)->nullable()->after('date_of_birth');
            }

            if (! Schema::hasColumn('users', 'passport_number')) {
                $table->text('passport_number')->nullable()->after('nationality');
            }

            if (! Schema::hasColumn('users', 'passport_expiry')) {
                $table->date('passport_expiry')->nullable()->after('passport_number');
            }
        });

        Schema::table('memberships', function (Blueprint $table): void {
            if (! Schema::hasColumn('memberships', 'shift')) {
                $table->string('shift', 100)->nullable()->after('job_title');
            }
        });

        Schema::table('settlement_periods', function (Blueprint $table): void {
            if (! Schema::hasColumn('settlement_periods', 'hold_reason')) {
                $table->string('hold_reason', 50)->nullable()->after('status');
            }
        });

        Schema::table('hotel_bookings', function (Blueprint $table): void {
            if (! Schema::hasColumn('hotel_bookings', 'guest_country')) {
                $table->char('guest_country', 2)->nullable()->after('guest_name');
            }

            if (! Schema::hasColumn('hotel_bookings', 'source')) {
                $table->string('source', 40)->nullable()->after('guest_country');
            }

            if (! Schema::hasColumn('hotel_bookings', 'expected_arrival_time')) {
                $table->time('expected_arrival_time')->nullable()->after('source');
            }

            if (! Schema::hasColumn('hotel_bookings', 'arrival_status')) {
                $table->string('arrival_status', 20)->default('expected')->after('expected_arrival_time');
            }

            if (! Schema::hasColumn('hotel_bookings', 'special_requests')) {
                $table->json('special_requests')->nullable()->after('arrival_status');
            }
        });
    }

    public function down(): void
    {
        Schema::table('settlement_periods', function (Blueprint $table): void {
            if (Schema::hasColumn('settlement_periods', 'hold_reason')) {
                $table->dropColumn('hold_reason');
            }
        });

        Schema::table('hotel_bookings', function (Blueprint $table): void {
            foreach (['special_requests', 'arrival_status', 'expected_arrival_time', 'source', 'guest_country'] as $column) {
                if (Schema::hasColumn('hotel_bookings', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        Schema::table('memberships', function (Blueprint $table): void {
            if (Schema::hasColumn('memberships', 'shift')) {
                $table->dropColumn('shift');
            }
        });

        Schema::table('users', function (Blueprint $table): void {
            foreach (['passport_expiry', 'passport_number', 'gender'] as $column) {
                if (Schema::hasColumn('users', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
