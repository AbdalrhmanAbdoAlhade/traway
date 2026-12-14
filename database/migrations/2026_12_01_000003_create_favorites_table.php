<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('favorites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->string('favoritable_type', 100);
            $table->unsignedBigInteger('favoritable_id');
            $table->string('favorite_type', 30)->default('general');
            $table->string('note', 255)->nullable();
            $table->timestamps();

            $table->unique(['customer_id', 'favoritable_type', 'favoritable_id'], 'cust_fav_uniq');
            $table->index(['favoritable_type', 'favoritable_id'], 'fav_morph_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('favorites');
    }
};
