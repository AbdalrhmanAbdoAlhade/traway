<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trips', function (Blueprint $table) {
            $table->id();
            $table->foreignId('partner_id')->constrained('partners')->cascadeOnDelete();
            $table->string('name', 150);
            $table->string('type', 30)->index();        // adventure | daily_tour | cultural | group_program
            $table->string('destination', 150);
            $table->string('duration', 50);             // "8 ساعات" | "3 أيام"
            $table->text('description')->nullable();
            $table->decimal('adult_price', 8, 2);
            $table->decimal('child_price', 8, 2)->nullable();
            $table->unsignedSmallInteger('max_group_size')->default(12);
            $table->decimal('commission_rate', 5, 2)->default(10.00); // Traway %
            $table->json('inclusions')->nullable();     // ما تشمله الرحلة
            $table->string('status', 20)->default('draft')->index(); // draft|pending_review|published|archived|ended
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trips');
    }
};
