<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;


return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('email', 190)->nullable()->index();
            $table->string('phone', 30)->nullable()->index();
            $table->string('passport_number', 50)->nullable()->index();
            $table->string('nationality', 80)->nullable();
            $table->string('status', 20)->default('active')->index(); // active | suspended | deletion_requested
            $table->timestamp('deletion_requested_at')->nullable();
            $table->unsignedInteger('bookings_count')->default(0);
            $table->decimal('total_spent', 12, 2)->default(0);
            $table->timestamp('last_activity_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};
