<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('visa_type_documents')) {
            return;
        }

        Schema::table('visa_type_documents', function (Blueprint $table) {
            if (! Schema::hasColumn('visa_type_documents', 'name_ar')) {
                $table->string('name_ar', 100)->nullable()->after('name');
            }

            if (! Schema::hasColumn('visa_type_documents', 'name_en')) {
                $table->string('name_en', 100)->nullable()->after('name_ar');
            }
        });

        // Preserve the existing Arabic document names.
        DB::table('visa_type_documents')
            ->whereNull('name_ar')
            ->whereNotNull('name')
            ->update(['name_ar' => DB::raw('name')]);
    }

    public function down(): void
    {
        if (! Schema::hasTable('visa_type_documents')) {
            return;
        }

        Schema::table('visa_type_documents', function (Blueprint $table) {
            $columns = [];

            if (Schema::hasColumn('visa_type_documents', 'name_ar')) {
                $columns[] = 'name_ar';
            }

            if (Schema::hasColumn('visa_type_documents', 'name_en')) {
                $columns[] = 'name_en';
            }

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
