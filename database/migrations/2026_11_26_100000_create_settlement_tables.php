<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One closed claim over a fixed 15-day window of a partner's ledger.
        Schema::create('settlement_periods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->restrictOnDelete();
            $table->date('period_start');
            $table->date('period_end');
            // pending | processing | transferred | failed
            $table->string('status', 20)->default('pending');

            // All money is signed integer cents (USD).
            $table->bigInteger('sales_cents')->default(0);
            $table->bigInteger('commission_cents')->default(0);
            $table->bigInteger('refunds_cents')->default(0);
            $table->bigInteger('gateway_fees_cents')->default(0);
            $table->bigInteger('chargebacks_cents')->default(0);
            $table->bigInteger('adjustments_cents')->default(0);
            $table->bigInteger('net_cents')->default(0);
            $table->bigInteger('carried_in_cents')->default(0);
            $table->bigInteger('carried_out_cents')->default(0);
            $table->bigInteger('due_cents')->default(0);
            $table->unsignedInteger('items_count')->default(0);

            $table->foreignId('payout_request_id')->nullable()
                ->constrained('payout_requests')->restrictOnDelete();

            $table->timestamp('computed_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('transferred_at')->nullable();
            $table->text('failure_reason')->nullable();
            $table->timestamps();

            // Windows are fixed blocks, so one period per partner per window start.
            $table->unique(['organization_id', 'period_start']);
            $table->index(['status', 'period_end']);
        });

        // Which ledger entries a period claims. An entry can be claimed once, ever.
        Schema::create('settlement_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('settlement_period_id')->constrained('settlement_periods')->cascadeOnDelete();
            $table->foreignId('partner_ledger_entry_id')->constrained('partner_ledger_entries')->restrictOnDelete();
            $table->bigInteger('amount_cents');
            $table->timestamps();

            $table->unique('partner_ledger_entry_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settlement_items');
        Schema::dropIfExists('settlement_periods');
    }
};
