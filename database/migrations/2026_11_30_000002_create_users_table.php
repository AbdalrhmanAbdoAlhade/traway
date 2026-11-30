<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('email', 190)->unique();
            $table->string('phone', 30)->nullable();
            $table->string('password')->nullable(); // بيتحدد وقت التفعيل
            $table->string('role', 30)->index(); // admin | company_owner | hotel_owner | employee
            $table->string('employee_type', 30)->nullable(); // admin_staff | partner_staff
            $table->foreignId('partner_id')->nullable()->constrained('partners')->nullOnDelete();
            $table->json('permissions')->nullable();
            $table->string('status', 20)->default('pending')->index(); // pending | active | suspended
            $table->timestamp('email_verified_at')->nullable();
            $table->timestamp('last_login_at')->nullable();
            $table->rememberToken();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('users');
    }
};
