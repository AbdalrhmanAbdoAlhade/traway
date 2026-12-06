<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('trips', function (Blueprint $table) {
            $table->decimal('rating', 3, 2)->default(0)->after('inclusions');
            $table->unsignedInteger('reviews_count')->default(0)->after('rating');
            $table->json('guide_languages')->nullable()->after('reviews_count');
            $table->boolean('is_featured')->default(false)->after('guide_languages');
        });

        Schema::table('visa_countries', function (Blueprint $table) {
            $table->string('region', 20)->nullable()->after('name');
            $table->string('image_path', 255)->nullable()->after('region');
        });

        Schema::table('visa_types', function (Blueprint $table) {
            $table->string('code', 40)->nullable()->after('name');
        });

        Schema::table('esim_packages', function (Blueprint $table) {
            $table->string('country_iso', 2)->nullable()->after('country');
            $table->index('country_iso');
        });

        Schema::table('esim_orders', function (Blueprint $table) {
            $table->string('smdp_address', 190)->nullable()->after('status');
            $table->string('activation_code', 190)->nullable()->after('smdp_address');
            $table->string('lpa_string', 500)->nullable()->after('activation_code');
        });
    }

    public function down(): void
    {
        Schema::table('esim_orders', function (Blueprint $table) {
            $table->dropColumn(['smdp_address', 'activation_code', 'lpa_string']);
        });

        Schema::table('esim_packages', function (Blueprint $table) {
            $table->dropIndex(['country_iso']);
            $table->dropColumn('country_iso');
        });

        Schema::table('visa_types', function (Blueprint $table) {
            $table->dropColumn('code');
        });

        Schema::table('visa_countries', function (Blueprint $table) {
            $table->dropColumn(['region', 'image_path']);
        });

        Schema::table('trips', function (Blueprint $table) {
            $table->dropColumn(['rating', 'reviews_count', 'guide_languages', 'is_featured']);
        });
    }
};