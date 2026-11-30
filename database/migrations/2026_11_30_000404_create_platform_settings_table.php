<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // إعدادات المنصة — key/value مجمّعة في groups
        // flights | visas | support | payments
        Schema::create('platform_settings', function (Blueprint $table) {
            $table->id();
            $table->string('group', 30)->index();   // flights | visas | support | payments
            $table->string('key', 80)->unique();     // flights.enabled | visa.processing_hours
            $table->json('value')->nullable();       // متعدد اللغات أو مصفوفة
            $table->string('type', 20)->default('string'); // string|boolean|integer|array
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_settings');
    }
};
