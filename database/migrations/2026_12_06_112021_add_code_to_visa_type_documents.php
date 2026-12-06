<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('visa_type_documents', function (Blueprint $table) {
            $table->string('code', 40)->nullable()->after('name');
        });
    }

    public function down(): void
    {
        Schema::table('visa_type_documents', function (Blueprint $table) {
            $table->dropColumn('code');
        });
    }
};