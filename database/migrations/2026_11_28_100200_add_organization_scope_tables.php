<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Contracted services and the countries a partner may process visas for.
 * Additive only; existing organizations keep working without rows.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('organization_services')) {
            Schema::create('organization_services', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
                $table->string('service', 40);
                $table->timestamps();

                $table->unique(['organization_id', 'service']);
            });
        }

        if (! Schema::hasTable('organization_visa_countries')) {
            Schema::create('organization_visa_countries', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
                $table->foreignId('country_id')->constrained()->cascadeOnDelete();
                $table->timestamps();

                $table->unique(['organization_id', 'country_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('organization_visa_countries');
        Schema::dropIfExists('organization_services');
    }
};
