<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employee_roles', function (Blueprint $table) {
            $table->string('type', 30)->default('admin')->after('partner_id');
            $table->index(['partner_id', 'type']);
        });

        // الأدوار القديمة التابعة لشركاء تاخد نوع الشريك
        foreach (['hotel', 'tourism_company'] as $type) {
            DB::table('employee_roles')
                ->whereIn('partner_id', DB::table('partners')->where('type', $type)->select('id'))
                ->update(['type' => $type]);
        }
    }

    public function down(): void
    {
        Schema::table('employee_roles', function (Blueprint $table) {
            $table->dropIndex(['partner_id', 'type']);
            $table->dropColumn('type');
        });
    }
};