<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hotel_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('partner_id')->unique()->constrained('partners')->cascadeOnDelete();
            $table->string('name', 150);
            $table->unsignedTinyInteger('star_rating')->default(3);   // التصنيف: 5 نجوم
            $table->string('city', 100)->nullable();
            $table->text('address')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('check_in_time', 5)->default('14:00');     // موعد الدخول
            $table->string('check_out_time', 5)->default('12:00');    // موعد الخروج
            $table->string('reception_phone', 30)->nullable();        // هاتف الاستقبال
            $table->text('description')->nullable();
            $table->text('cancellation_policy')->nullable();          // سياسة الإلغاء
            $table->json('amenities')->nullable();                     // المرافق
            $table->boolean('is_published')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hotel_profiles');
    }
};
