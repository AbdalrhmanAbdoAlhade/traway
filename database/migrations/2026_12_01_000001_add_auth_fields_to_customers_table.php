<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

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
    }

    public function down(): void
    {
        $columns = [
            'password', 'email_verified_at', 'last_login_at', 'locale',
            'avatar', 'gender', 'birth_date', 'city', 'country_code',
            'otp_code', 'otp_expires_at', 'fcm_token', 'marketing_consent',
        ];

        $existing = array_values(array_filter(
            $columns,
            fn (string $col) => Schema::hasColumn('customers', $col)
        ));

        if ($existing) {
            Schema::table('customers', function (Blueprint $table) use ($existing) {
                $table->dropColumn($existing);
            });
        }
    }
};
