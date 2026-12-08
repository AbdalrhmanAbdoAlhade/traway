<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * إضافة حقول للرحلات:
 *  - meeting_time: وقت تجمع المسافرين (مثال: "8:00 صباحًا أمام الفندق")
 *  - free_cancellation_hours: عدد ساعات الإلغاء المجاني قبل الموعد
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('trips', function (Blueprint $table) {
            $table->string('meeting_time', 100)->nullable()->after('duration');
            $table->unsignedSmallInteger('free_cancellation_hours')->default(24)->after('meeting_time');
            $table->string('region', 60)->nullable()->after('destination')->index();
        });
    }

    public function down(): void
    {
        Schema::table('trips', function (Blueprint $table) {
            $table->dropIndex(['region']);
            $table->dropColumn(['meeting_time', 'free_cancellation_hours', 'region']);
        });
    }
};
