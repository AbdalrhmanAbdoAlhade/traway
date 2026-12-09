<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->text('qr_token')->nullable();
            $table->char('qr_token_hash', 64)->nullable()->unique();
        });

        Schema::table('hotel_bookings', function (Blueprint $table) {
            $table->text('qr_token')->nullable();
            $table->char('qr_token_hash', 64)->nullable()->unique();
        });
    }

    public function down(): void
    {
        Schema::table('hotel_bookings', function (Blueprint $table) {
            $table->dropUnique(['qr_token_hash']);
            $table->dropColumn(['qr_token', 'qr_token_hash']);
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->dropUnique(['qr_token_hash']);
            $table->dropColumn(['qr_token', 'qr_token_hash']);
        });
    }
};
