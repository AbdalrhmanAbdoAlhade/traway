// 2026_11_30_000305_add_catalog_fields_to_visa_requests_table.php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('visa_requests', function (Blueprint $table) {
            $table->foreignId('visa_type_id')->nullable()->after('country_code')->constrained('visa_types')->nullOnDelete();
            $table->decimal('amount', 10, 2)->nullable()->after('validity_days');
            $table->decimal('commission_amount', 10, 2)->nullable()->after('amount');
        });
    }

    public function down(): void
    {
        Schema::table('visa_requests', function (Blueprint $table) {
            $table->dropConstrainedForeignId('visa_type_id');
            $table->dropColumn(['amount', 'commission_amount']);
        });
    }
};
