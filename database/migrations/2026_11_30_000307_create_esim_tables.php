<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('esim_settings', function (Blueprint $table) {
            $table->id();
            $table->string('provider_name', 150)->nullable();
            $table->string('api_key', 255)->nullable();
            $table->string('status', 20)->default('disconnected'); // connected | disconnected
            $table->timestamp('last_synced_at')->nullable();
            $table->unsignedSmallInteger('countries_available')->default(0);
            $table->decimal('account_balance', 12, 2)->default(0);
            $table->decimal('margin_percent', 5, 2)->default(35.00); // هامش الربح العام
            $table->timestamps();
        });

        Schema::create('esim_packages', function (Blueprint $table) {
            $table->id();
            $table->string('country', 100);                 // تركيا
            $table->string('data_amount', 30);              // 3GB | غير محدود
            $table->unsignedSmallInteger('validity_days')->nullable();
            $table->boolean('unlimited')->default(false);
            $table->decimal('provider_cost', 8, 2);
            $table->decimal('final_cost', 8, 2);            // التكلفة النهائية
            $table->decimal('sell_price', 8, 2);            // سعر البيع
            $table->boolean('is_published')->default(true);
            $table->string('coverage', 150)->nullable();
            $table->string('speed', 50)->nullable();
            $table->string('refund_policy', 150)->nullable();
            $table->text('features')->nullable();
            $table->string('activation', 150)->nullable();
            $table->timestamps();

            $table->index(['country', 'is_published']);
        });

        Schema::create('esim_orders', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 20)->unique();      // TW-48190
            $table->foreignId('esim_package_id')->constrained()->cascadeOnDelete();
            $table->string('client_name', 150);
            $table->decimal('amount', 10, 2);
            $table->decimal('commission_amount', 10, 2)->nullable();
            $table->string('status', 20)->default('pending')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('esim_orders');
        Schema::dropIfExists('esim_packages');
        Schema::dropIfExists('esim_settings');
    }
};
