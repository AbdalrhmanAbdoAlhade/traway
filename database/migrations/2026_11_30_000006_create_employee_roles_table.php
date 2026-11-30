<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_roles', function (Blueprint $table) {
            $table->id();
            // null = دور تابع لإدارة Traway (أدوار النظام)
            $table->foreignId('partner_id')->nullable()->constrained('partners')->cascadeOnDelete();
            $table->json('name'); // {"ar":"محاسب","en":"Accountant"}
            $table->json('permissions'); // {"bookings":["view","edit"],...}
            $table->boolean('is_system')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['partner_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_roles');
    }
};
