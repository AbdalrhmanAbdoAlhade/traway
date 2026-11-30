<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * favorites
 * المفضّلة لدى العميل (polymorphic) — يدعم:
 *   trips, hotels, visa_countries, destinations
 *
 * favoritable_type  يخزّن اسم الموديل (App\Models\Trip, App\Models\HotelProfile, ...)
 * favoritable_id    معرّف السجل
 *
 * العلاقة: customer 1 ↔ n favorites
 * علاقة polymorphic على favoritable.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('favorites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')
                ->constrained('customers')
                ->cascadeOnDelete();

            // Polymorphic: يسمح بـ Trip / HotelProfile / VisaCountry / Destination
            $table->string('favoritable_type', 100);
            $table->unsignedBigInteger('favoritable_id');

            $table->string('favorite_type', 30)->default('general');
            // general | wishlist | later | compare

            $table->string('note', 255)->nullable();
            $table->timestamps();

            // فهرس مركّب لمنع تكرار نفس العنصر لنفس العميل
            $table->unique(
                ['customer_id', 'favoritable_type', 'favoritable_id'],
                'cust_fav_uniq'
            );

            $table->index(['favoritable_type', 'favoritable_id'], 'fav_morph_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('favorites');
    }ررررررررررر
