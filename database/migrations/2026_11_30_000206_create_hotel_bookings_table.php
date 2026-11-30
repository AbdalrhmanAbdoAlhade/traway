<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hotel_bookings', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 20)->unique();          // TW-48209
            $table->foreignId('partner_id')->constrained('partners')->cascadeOnDelete();
            $table->foreignId('room_type_id')->constrained()->cascadeOnDelete();
            $table->foreignId('room_id')->nullable()->constrained()->nullOnDelete();
            $table->string('guest_name', 150);
            $table->string('guest_phone', 30)->nullable();
            $table->unsignedTinyInteger('adults')->default(1);
            $table->unsignedTinyInteger('children')->default(0);
            $table->date('check_in');
            $table->date('check_out');
            $table->unsignedTinyInteger('nights');
            $table->decimal('total_amount', 10, 2);
            $table->string('source', 20)->default('traway')->index(); // traway | direct
            $table->string('status', 20)->default('pending')->index();
            $table->string('arrival_time', 5)->nullable();      // متوقع 3 م
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['partner_id', 'check_in']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hotel_bookings');
    }
};
