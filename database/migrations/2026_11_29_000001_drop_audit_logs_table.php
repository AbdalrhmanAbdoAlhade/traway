<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * Audit logs were removed from the product by owner decision. Existing
 * installations may still carry the table from the old security architecture;
 * fresh installations never create it. Nothing replaces it: status_histories
 * remains the transition trail for bookings, payments, refunds, settlements,
 * visa applications and the other entities that already use it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('audit_logs');
    }

    public function down(): void
    {
        // The feature is removed; recreating an unused audit table would be
        // misleading. A restore requires an explicit product decision.
    }
};
