<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('esim_orders', function (Blueprint $table) {
            $table->string('promo_code', 30)->nullable()->after('amount');
            $table->decimal('discount_amount', 10, 2)->default(0)->after('promo_code');
            $table->index(['customer_id', 'promo_code']);
        });
    }

    public function down(): void
    {
        Schema::table('esim_orders', function (Blueprint $table) {
            $table->dropIndex(['customer_id', 'promo_code']);
            $table->dropColumn(['promo_code', 'discount_amount']);
        });
    }
};