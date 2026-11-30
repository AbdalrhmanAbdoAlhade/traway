<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('partner_request_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('partner_request_id')->constrained('partner_requests')->cascadeOnDelete();
            $table->string('type', 40); // tourism_license | hotel_license | commercial_register | tax_card
            $table->string('file_path');
            $table->string('original_name');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('partner_request_documents');
    }
};
