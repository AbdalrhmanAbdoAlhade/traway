<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * يضيف أعمدة المصادقة + الملف الشخصي الموسّع لجدول العملاء الحالي.
 * لا يمسّ الأعمدة الموجودة (name, email, phone, passport_number, nationality,
 * status, deletion_requested_at, bookings_count, total_spent, last_activity_at).
 *
 * أعمدة جديدة:
 *  - password            : كلمة المرور (hashed)
 *  - email_verified_at   : timestamp تفعيل البريد
 *  - last_login_at       : آخر دخول
 *  - locale              : ar | en
 *  - avatar              : مسار صورة العميل (تخزين في public/disk)
 *  - gender              : male | female | other | null
 *  - birth_date          : تاريخ الميلاد
 *  - city                : المدينة
 *  - country_code        : رمز الدولة (eg, sa, ae, ...)
 *  - otp_code            : رمز التحقق OTP (للتحقق بالهاتف أو إعادة تعيين كلمة المرور)
 *  - otp_expires_at      : انتهاء صلاحية OTP
 *  - fcm_token           : توكنen Firebase Cloud Messaging للإشعارات
 *  - preferred_language  : مفضّل العرض (نفس locale كـ fallback)
 *  - marketing_consent   : هل وافق على الاستلام التسويقي
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->string('password')->nullable()->after('email');
            $table->timestamp('email_verified_at')->nullable()->after('password');
            $table->timestamp('last_login_at')->nullable()->after('email_verified_at');
            $table->string('locale', 5)->default('ar')->after('nationality');
            $table->string('avatar', 255)->nullable()->after('locale');
            $table->string('gender', 20)->nullable()->after('avatar');
            $table->date('birth_date')->nullable()->after('gender');
            $table->string('city', 100)->nullable()->after('birth_date');
            $table->string('country_code', 3)->nullable()->after('city');
            $table->string('otp_code', 8)->nullable()->after('country_code');
            $table->timestamp('otp_expires_at')->nullable()->after('otp_code');
            $table->string('fcm_token', 255)->nullable()->after('otp_expires_at');
            $table->boolean('marketing_consent')->default(true)->after('fcm_token');
        });

        // فهرس على البريد لأن العملاء هيدخلوا بيه
        Schema::table('customers', function (Blueprint $table) {
            $table->index('email', 'customers_email_index');
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropIndex('customers_email_index');

            $columns = [
                'password', 'email_verified_at', 'last_login_at', 'locale',
                'avatar', 'gender', 'birth_date', 'city', 'country_code',
                'otp_code', 'otp_expires_at', 'fcm_token', 'marketing_consent',
            ];

            foreach ($columns as $col) {
                if (Schema::hasColumn('customers', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
