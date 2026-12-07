<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
public function up(): void
{
    Schema::create('promotables', function (Blueprint $table) {
        $table->id();
        $table->foreignId('promotion_id')
              ->constrained()
              ->cascadeOnDelete();
        $table->string('promotable_type', 50);   // flight | hotel | package
        $table->unsignedBigInteger('promotable_id');

        $table->unique(['promotion_id', 'promotable_type', 'promotable_id']);
        $table->index(['promotable_type', 'promotable_id']);
    });
}

public function down(): void
{
    Schema::dropIfExists('promotables');
}
};
