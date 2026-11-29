<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Forward-only reconciliation of the settlement schema.
 *
 * Staging was created from an earlier draft that used `settlements` and
 * `settlement_items.settlement_id`, while the current source expects
 * `settlement_periods` and `settlement_items.settlement_period_id`.
 *
 * Strategy:
 *   - never drop a table or a column;
 *   - rename the legacy table only when the canonical table is absent;
 *   - otherwise leave the legacy table untouched and converge the canonical one;
 *   - add only missing columns/indexes.
 *
 * The staging tables were reported empty, but the same code is safe if rows
 * exist: a rename preserves them and every added column is nullable/defaulted.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->ensureSettlementPeriods();
        $this->ensureSettlementItems();
    }

    public function down(): void
    {
        // Forward-only corrective migration. Never undo automatically.
    }

    private function ensureSettlementPeriods(): void
    {
        if (! Schema::hasTable('settlement_periods')) {
            if (Schema::hasTable('settlements')) {
                Schema::rename('settlements', 'settlement_periods');
            } else {
                Schema::create('settlement_periods', function (Blueprint $table) {
                    $table->id();
                    $table->foreignId('organization_id')->constrained()->restrictOnDelete();
                    $table->date('period_start');
                    $table->date('period_end');
                    $table->string('status', 20)->default('pending');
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
                    $table->unsignedBigInteger('payout_request_id')->nullable();
                    $table->timestamp('computed_at')->nullable();
                    $table->timestamp('submitted_at')->nullable();
                    $table->timestamp('transferred_at')->nullable();
                    $table->timestamp('closed_at')->nullable();
                    $table->timestamp('cancelled_at')->nullable();
                    $table->text('failure_reason')->nullable();
                    $table->timestamps();
                });
            }
        }

        $columns = [
            'period_start' => fn (Blueprint $t) => $t->date('period_start')->nullable(),
            'period_end' => fn (Blueprint $t) => $t->date('period_end')->nullable(),
            'status' => fn (Blueprint $t) => $t->string('status', 20)->default('pending'),
            'sales_cents' => fn (Blueprint $t) => $t->bigInteger('sales_cents')->default(0),
            'commission_cents' => fn (Blueprint $t) => $t->bigInteger('commission_cents')->default(0),
            'refunds_cents' => fn (Blueprint $t) => $t->bigInteger('refunds_cents')->default(0),
            'gateway_fees_cents' => fn (Blueprint $t) => $t->bigInteger('gateway_fees_cents')->default(0),
            'chargebacks_cents' => fn (Blueprint $t) => $t->bigInteger('chargebacks_cents')->default(0),
            'adjustments_cents' => fn (Blueprint $t) => $t->bigInteger('adjustments_cents')->default(0),
            'net_cents' => fn (Blueprint $t) => $t->bigInteger('net_cents')->default(0),
            'carried_in_cents' => fn (Blueprint $t) => $t->bigInteger('carried_in_cents')->default(0),
            'carried_out_cents' => fn (Blueprint $t) => $t->bigInteger('carried_out_cents')->default(0),
            'due_cents' => fn (Blueprint $t) => $t->bigInteger('due_cents')->default(0),
            'items_count' => fn (Blueprint $t) => $t->unsignedInteger('items_count')->default(0),
            'payout_request_id' => fn (Blueprint $t) => $t->unsignedBigInteger('payout_request_id')->nullable(),
            'computed_at' => fn (Blueprint $t) => $t->timestamp('computed_at')->nullable(),
            'submitted_at' => fn (Blueprint $t) => $t->timestamp('submitted_at')->nullable(),
            'transferred_at' => fn (Blueprint $t) => $t->timestamp('transferred_at')->nullable(),
            'closed_at' => fn (Blueprint $t) => $t->timestamp('closed_at')->nullable(),
            'cancelled_at' => fn (Blueprint $t) => $t->timestamp('cancelled_at')->nullable(),
            'failure_reason' => fn (Blueprint $t) => $t->text('failure_reason')->nullable(),
        ];

        foreach ($columns as $name => $definition) {
            if (! Schema::hasColumn('settlement_periods', $name)) {
                Schema::table('settlement_periods', function (Blueprint $table) use ($definition) {
                    $definition($table);
                });
            }
        }

        if (Schema::hasColumn('settlement_periods', 'payout_request_id')) {
            $this->addIndexIfMissing('settlement_periods', ['organization_id', 'period_start'], true);
            $this->addIndexIfMissing('settlement_periods', ['status', 'period_end']);
        }
    }

    private function ensureSettlementItems(): void
    {
        if (! Schema::hasTable('settlement_items')) {
            Schema::create('settlement_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('settlement_period_id')->constrained('settlement_periods')->cascadeOnDelete();
                $table->foreignId('partner_ledger_entry_id')->constrained('partner_ledger_entries')->restrictOnDelete();
                $table->bigInteger('amount_cents');
                $table->timestamps();
                $table->unique('partner_ledger_entry_id');
            });

            return;
        }

        if (Schema::hasColumn('settlement_items', 'settlement_id')
            && ! Schema::hasColumn('settlement_items', 'settlement_period_id')) {
            Schema::table('settlement_items', function (Blueprint $table) {
                $table->renameColumn('settlement_id', 'settlement_period_id');
            });
        }

        if (! Schema::hasColumn('settlement_items', 'settlement_period_id')) {
            Schema::table('settlement_items', function (Blueprint $table) {
                $table->unsignedBigInteger('settlement_period_id')->nullable();
            });
        }

        if (Schema::hasColumn('settlement_items', 'settlement_id')
            && Schema::hasColumn('settlement_items', 'settlement_period_id')) {
            DB::table('settlement_items')
                ->whereNull('settlement_period_id')
                ->update(['settlement_period_id' => DB::raw('settlement_id')]);
        }

        foreach ([
            'partner_ledger_entry_id' => fn (Blueprint $t) => $t->unsignedBigInteger('partner_ledger_entry_id')->nullable(),
            'amount_cents' => fn (Blueprint $t) => $t->bigInteger('amount_cents')->default(0),
            'created_at' => fn (Blueprint $t) => $t->timestamp('created_at')->nullable(),
            'updated_at' => fn (Blueprint $t) => $t->timestamp('updated_at')->nullable(),
        ] as $name => $definition) {
            if (! Schema::hasColumn('settlement_items', $name)) {
                Schema::table('settlement_items', function (Blueprint $table) use ($definition) {
                    $definition($table);
                });
            }
        }

        $this->addIndexIfMissing('settlement_items', ['settlement_period_id']);
        $this->addIndexIfMissing('settlement_items', ['partner_ledger_entry_id'], true);
    }

    /**
     * @param  array<int, string>  $columns
     */
    private function addIndexIfMissing(string $table, array $columns, bool $unique = false): void
    {
        $name = strtolower($table.'_'.implode('_', $columns).($unique ? '_unique' : '_index'));

        foreach (Schema::getIndexes($table) as $index) {
            if (($index['name'] ?? null) === $name) {
                return;
            }
        }

        try {
            Schema::table($table, function (Blueprint $blueprint) use ($columns, $name, $unique) {
                $unique
                    ? $blueprint->unique($columns, $name)
                    : $blueprint->index($columns, $name);
            });
        } catch (Throwable) {
            // Existing data may already violate the constraint. Never destroy it
            // automatically; the index can be added after manual reconciliation.
        }
    }
};
