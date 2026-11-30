<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('visa_requests', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 20)->unique();  // TW-48201
            $table->foreignId('partner_id')->constrained('partners')->cascadeOnDelete();
            $table->string('client_name', 150);
            $table->string('country_code', 2)->index(); // AE | TR | GE | AZ
            $table->string('visa_type', 20);            // tourist | business | electronic
            $table->unsignedSmallInteger('validity_days')->nullable(); // سياحية 30 يوم
            $table->string('status', 20)->default('new')->index();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visa_requests');
    }
};
