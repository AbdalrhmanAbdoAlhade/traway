<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('employee_roles', function (Blueprint $table) {
            $table->string('type', 30)
                  ->default('partner_staff')
                  ->after('partner_id')
                  ->index();
        });
    }

    public function down(): void
    {
        Schema::table('employee_roles', function (Blueprint $table) {
            $table->dropIndex(['type']);
            $table->dropColumn('type');
        });
    }
};