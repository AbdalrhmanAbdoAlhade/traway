<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('partner_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('partner_id')->constrained()->cascadeOnDelete();
            $table->string('type', 40);                 // tourism_license | commercial_register | tax_card
            $table->string('file_path');
            $table->date('expiry_date')->nullable();    // "مستند منتهي"
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('partner_documents');
    }
};
