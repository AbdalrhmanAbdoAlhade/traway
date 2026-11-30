<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 20)->unique();  // TR-33107
            $table->foreignId('partner_id')->constrained('partners')->cascadeOnDelete();
            $table->foreignId('trip_id')->constrained()->cascadeOnDelete();
            $table->foreignId('departure_id')->nullable()->constrained('trip_departures')->nullOnDelete();
            $table->string('client_name', 150);
            $table->string('client_phone', 30)->nullable();
            $table->string('client_email', 190)->nullable();
            $table->unsignedTinyInteger('adults')->default(1);
            $table->unsignedTinyInteger('children')->default(0);
            $table->decimal('total_amount', 10, 2);
            $table->string('status', 20)->default('pending')->index(); // pending|confirmed|cancelled
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
