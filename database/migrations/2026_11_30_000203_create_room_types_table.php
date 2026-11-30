<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('room_types', function (Blueprint $table) {
            $table->id();
            $table->foreignId('partner_id')->constrained('partners')->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('bed_type', 100)->nullable();       // سرير كينج + صالة
            $table->unsignedSmallInteger('area_sqm')->nullable();
            $table->unsignedTinyInteger('max_adults')->default(2);
            $table->unsignedTinyInteger('max_children')->default(0);
            $table->unsignedSmallInteger('total_rooms');        // 30 غرفة / 12 جناح
            $table->decimal('base_price', 8, 2);                // من $128 / ليلة
            $table->boolean('breakfast_included')->default(false);
            $table->string('image_path')->nullable();
            $table->boolean('is_published')->default(false)->index(); // منشورة / غير منشورة
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('room_types');
    }
};
