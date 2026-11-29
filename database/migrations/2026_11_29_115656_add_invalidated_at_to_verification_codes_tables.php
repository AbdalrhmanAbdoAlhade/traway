<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('phone_verification_codes', 'invalidated_at')) {
            Schema::table('phone_verification_codes', function (Blueprint $table): void {
                $table->timestamp('invalidated_at')->nullable()->after('verified_at');
            });
        }

        if (! Schema::hasColumn('email_verification_codes', 'invalidated_at')) {
            Schema::table('email_verification_codes', function (Blueprint $table): void {
                $table->timestamp('invalidated_at')->nullable()->after('verified_at');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('phone_verification_codes', 'invalidated_at')) {
            Schema::table('phone_verification_codes', fn (Blueprint $table) => $table->dropColumn('invalidated_at'));
        }
        if (Schema::hasColumn('email_verification_codes', 'invalidated_at')) {
            Schema::table('email_verification_codes', fn (Blueprint $table) => $table->dropColumn('invalidated_at'));
        }
    }
};
