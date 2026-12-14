<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // العروض الترويجية (شرائح بانية + خصم %)
        Schema::create('promotions', function (Blueprint $table) {
            $table->id();
            $table->string('title');                          // عرض شهر العسل - جزر المالديف
            $table->string('service', 20)->index();           // trip | hotel | flight | visa | esim | package
            $table->string('destination', 100)->nullable();   // المالديف / دبي / أوروبا
            $table->unsignedTinyInteger('discount_percent');  // 20
            $table->string('image_path', 255)->nullable();
            $table->boolean('is_featured')->default(false);   // يظهر في السلايدر
            $table->boolean('is_active')->default(true);
            $table->date('starts_at')->nullable();
            $table->date('ends_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        // أكواد الخصم
        Schema::create('promo_codes', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();              // TRAWAY10
            $table->unsignedTinyInteger('discount_percent');  // 10
            $table->string('scope', 20)->default('first_booking'); // first_booking | all | specific_service
            $table->string('applies_to', 20)->nullable();     // trip | hotel | flight | visa | esim (لو scope=specific_service)
            $table->unsignedInteger('max_uses')->nullable();   // null = غير محدود
            $table->unsignedInteger('used_count')->default(0);
            $table->date('starts_at')->nullable();
            $table->date('ends_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        // الباقات المميزة (Featured Packages)
        Schema::create('featured_packages', function (Blueprint $table) {
            $table->id();
            $table->string('name');                            // دبي · 4 أيام
            $table->string('destination', 100);
            $table->unsignedTinyInteger('nights')->default(3);
            $table->decimal('price', 10, 2);
            $table->string('currency', 3)->default('USD');
            $table->string('image_path', 255)->nullable();
            $table->json('includes')->nullable();              // ["رحلات","فندق 4 نجوم","نقل"]
            $table->unsignedTinyInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('featured_packages');
        Schema::dropIfExists('promo_codes');
        Schema::dropIfExists('promotions');
    }
};
