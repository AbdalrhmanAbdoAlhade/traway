<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('trip_itineraries')) {
            return;
        }

        Schema::table('trip_itineraries', function (Blueprint $table) {
            if (! Schema::hasColumn('trip_itineraries', 'title_ar')) {
                $table->string('title_ar', 150)->nullable()->after('title');
            }

            if (! Schema::hasColumn('trip_itineraries', 'title_en')) {
                $table->string('title_en', 150)->nullable()->after('title_ar');
            }

            if (! Schema::hasColumn('trip_itineraries', 'description_ar')) {
                $table->text('description_ar')->nullable()->after('description');
            }

            if (! Schema::hasColumn('trip_itineraries', 'description_en')) {
                $table->text('description_en')->nullable()->after('description_ar');
            }
        });

        // نحافظ على البيانات القديمة: العمود القديم يتنسخ للعربي.
        DB::table('trip_itineraries')
            ->whereNull('title_ar')
            ->whereNotNull('title')
            ->update(['title_ar' => DB::raw('title')]);

        DB::table('trip_itineraries')
            ->whereNull('description_ar')
            ->whereNotNull('description')
            ->update(['description_ar' => DB::raw('description')]);
    }

    public function down(): void
    {
        if (! Schema::hasTable('trip_itineraries')) {
            return;
        }

        Schema::table('trip_itineraries', function (Blueprint $table) {
            $columns = [];

            foreach (['title_ar', 'title_en', 'description_ar', 'description_en'] as $column) {
                if (Schema::hasColumn('trip_itineraries', $column)) {
                    $columns[] = $column;
                }
            }

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};