<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('visa_countries', function (Blueprint $table) {
            $table->id();
            $table->string('code', 2)->unique();        // AE | SA | TR ...
            $table->string('name', 100);
            $table->boolean('is_active')->default(true);
            $table->foreignId('responsible_partner_id')->nullable()->constrained('partners')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('visa_types', function (Blueprint $table) {
            $table->id();
            $table->foreignId('visa_country_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);                // سياحية 30 يوم
            $table->decimal('price', 8, 2);
            $table->unsignedSmallInteger('stay_days')->nullable();
            $table->unsignedTinyInteger('processing_days_min')->nullable();
            $table->unsignedTinyInteger('processing_days_max')->nullable();
            $table->string('entries', 20)->default('single'); // single | multiple
            $table->boolean('is_active')->default(true);
            $table->unsignedTinyInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('visa_type_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('visa_type_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);                // صورة جواز السفر
            $table->string('format', 20)->default('PDF'); // PDF | JPG | PDF / JPG
            $table->boolean('is_required')->default(true);
            $table->unsignedTinyInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visa_type_documents');
        Schema::dropIfExists('visa_types');
        Schema::dropIfExists('visa_countries');
    }
};
