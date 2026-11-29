<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Additive tables required by the D21 tour editor and the flight search cache.
 * No existing table or column is altered.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tour_inclusions')) {
            Schema::create('tour_inclusions', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('tour_id')->constrained()->cascadeOnDelete();
                $table->json('label');
                $table->boolean('is_included')->default(true);
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->timestamps();

                $table->index(['tour_id', 'sort_order']);
            });
        }

        if (! Schema::hasTable('flight_offers_cache')) {
            Schema::create('flight_offers_cache', function (Blueprint $table): void {
                $table->id();
                $table->string('search_hash', 64)->unique();
                $table->json('payload');
                $table->timestamp('expires_at');
                $table->timestamps();

                $table->index('expires_at');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('flight_offers_cache');
        Schema::dropIfExists('tour_inclusions');
    }
};
