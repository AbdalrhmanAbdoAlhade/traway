<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('flight_bookings', function (Blueprint $table) {
            $table->id();
            $table->string('pnr', 10)->unique();            // TRW7K2
            $table->foreignId('partner_id')->nullable()->constrained('partners')->nullOnDelete();
            $table->string('client_name', 150);
            $table->string('client_phone', 30)->nullable();
            $table->string('origin', 100);                  // القاهرة
            $table->string('destination', 100);             // دبي
            $table->string('airline', 100)->nullable();     // مصر للطيران
            $table->date('flight_date');
            $table->unsignedTinyInteger('passengers')->default(1);
            $table->decimal('amount', 10, 2);
            $table->decimal('commission_amount', 10, 2)->nullable();
            $table->string('status', 20)->default('pending')->index();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('flight_bookings');
    }
};
