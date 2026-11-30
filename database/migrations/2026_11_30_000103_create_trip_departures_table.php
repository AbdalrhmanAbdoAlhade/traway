<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trip_departures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trip_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->string('time', 5);                  // "08:00"
            $table->string('location', 150);
            $table->unsignedSmallInteger('seats_total');
            $table->unsignedSmallInteger('seats_booked')->default(0);
            $table->string('status', 20)->default('available'); // available | full
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trip_departures');
    }
};
