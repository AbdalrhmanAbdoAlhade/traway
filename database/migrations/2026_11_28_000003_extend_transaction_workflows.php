<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Additive workflow columns and the tables required by the completed booking,
 * refund, payout, review and webhook lifecycles.
 *
 * Every alteration is guarded so the migration is safe on a database that was
 * partially created from an older draft of the schema.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->extendUsers();
        $this->extendCheckoutSessions();
        $this->extendBookings();
        $this->extendPayments();
        $this->extendRefunds();
        $this->extendPayoutRequests();
        $this->extendPayoutAccounts();
        $this->createPayoutItems();
        $this->createReviews();
        $this->createPaymentWebhookEvents();
    }

    public function down(): void
    {
        // Additive, forward-only migration.
    }

    private function extendUsers(): void
    {
        if (Schema::hasTable('users') && ! Schema::hasColumn('users', 'avatar')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('avatar')->nullable()->after('locale');
            });
        }
    }

    private function extendCheckoutSessions(): void
    {
        $this->addColumns('checkout_sessions', [
            'revalidated_at' => fn (Blueprint $t) => $t->timestamp('revalidated_at')->nullable(),
            'completed_at' => fn (Blueprint $t) => $t->timestamp('completed_at')->nullable(),
            'abandoned_at' => fn (Blueprint $t) => $t->timestamp('abandoned_at')->nullable(),
            'accepted_price_by' => fn (Blueprint $t) => $t->unsignedBigInteger('accepted_price_by')->nullable(),
            'booking_id' => fn (Blueprint $t) => $t->unsignedBigInteger('booking_id')->nullable(),
            'service_payload' => fn (Blueprint $t) => $t->json('service_payload')->nullable(),
        ]);

        if (Schema::hasTable('checkout_sessions')) {
            $this->addUniqueIndex('checkout_sessions', ['booking_id'], 'checkout_sessions_booking_id_unique');
        }
    }

    private function extendBookings(): void
    {
        $this->addColumns('bookings', [
            'cancellation_reason' => fn (Blueprint $t) => $t->text('cancellation_reason')->nullable(),
            'cancelled_by' => fn (Blueprint $t) => $t->unsignedBigInteger('cancelled_by')->nullable(),
            'refunded_at' => fn (Blueprint $t) => $t->timestamp('refunded_at')->nullable(),
            'confirmed_by' => fn (Blueprint $t) => $t->unsignedBigInteger('confirmed_by')->nullable(),
            'metadata' => fn (Blueprint $t) => $t->json('metadata')->nullable(),
        ]);
    }

    private function extendPayments(): void
    {
        $this->addColumns('payments', [
            'authorized_at' => fn (Blueprint $t) => $t->timestamp('authorized_at')->nullable(),
            'voided_at' => fn (Blueprint $t) => $t->timestamp('voided_at')->nullable(),
            'provider_fee_cents' => fn (Blueprint $t) => $t->unsignedBigInteger('provider_fee_cents')->nullable(),
            'metadata' => fn (Blueprint $t) => $t->json('metadata')->nullable(),
        ]);
    }

    private function extendRefunds(): void
    {
        $this->addColumns('refunds', [
            'provider' => fn (Blueprint $t) => $t->string('provider', 30)->nullable(),
            'requested_at' => fn (Blueprint $t) => $t->timestamp('requested_at')->nullable(),
            'rejected_by' => fn (Blueprint $t) => $t->unsignedBigInteger('rejected_by')->nullable(),
            'rejected_at' => fn (Blueprint $t) => $t->timestamp('rejected_at')->nullable(),
            'processed_by' => fn (Blueprint $t) => $t->unsignedBigInteger('processed_by')->nullable(),
            'confirmed_by' => fn (Blueprint $t) => $t->unsignedBigInteger('confirmed_by')->nullable(),
            'confirmed_at' => fn (Blueprint $t) => $t->timestamp('confirmed_at')->nullable(),
            'succeeded_at' => fn (Blueprint $t) => $t->timestamp('succeeded_at')->nullable(),
            'failed_at' => fn (Blueprint $t) => $t->timestamp('failed_at')->nullable(),
            'failure_reason' => fn (Blueprint $t) => $t->text('failure_reason')->nullable(),
            'manual_reference' => fn (Blueprint $t) => $t->string('manual_reference', 100)->nullable(),
            'receipt_path' => fn (Blueprint $t) => $t->string('receipt_path')->nullable(),
            'idempotency_key' => fn (Blueprint $t) => $t->string('idempotency_key', 100)->nullable(),
            'cancelled_at' => fn (Blueprint $t) => $t->timestamp('cancelled_at')->nullable(),
            'cancellation_reason' => fn (Blueprint $t) => $t->text('cancellation_reason')->nullable(),
        ]);

        if (Schema::hasTable('refunds')) {
            $this->addUniqueIndex('refunds', ['idempotency_key'], 'refunds_idempotency_key_unique');
            $this->addIndex('refunds', ['payment_id', 'status'], 'refunds_payment_id_status_index');
            $this->addIndex('refunds', ['booking_id', 'status'], 'refunds_booking_id_status_index');
        }
    }

    private function extendPayoutRequests(): void
    {
        $this->addColumns('payout_requests', [
            'currency' => fn (Blueprint $t) => $t->char('currency', 3)->default('USD'),
            'requested_at' => fn (Blueprint $t) => $t->timestamp('requested_at')->nullable(),
            'approved_by' => fn (Blueprint $t) => $t->unsignedBigInteger('approved_by')->nullable(),
            'approved_at' => fn (Blueprint $t) => $t->timestamp('approved_at')->nullable(),
            'rejected_by' => fn (Blueprint $t) => $t->unsignedBigInteger('rejected_by')->nullable(),
            'rejected_at' => fn (Blueprint $t) => $t->timestamp('rejected_at')->nullable(),
            'rejection_reason' => fn (Blueprint $t) => $t->text('rejection_reason')->nullable(),
            'processing_at' => fn (Blueprint $t) => $t->timestamp('processing_at')->nullable(),
            'confirmed_by' => fn (Blueprint $t) => $t->unsignedBigInteger('confirmed_by')->nullable(),
            'confirmed_at' => fn (Blueprint $t) => $t->timestamp('confirmed_at')->nullable(),
            'bank_reference' => fn (Blueprint $t) => $t->string('bank_reference', 100)->nullable(),
            'receipt_path' => fn (Blueprint $t) => $t->string('receipt_path')->nullable(),
            'cancelled_at' => fn (Blueprint $t) => $t->timestamp('cancelled_at')->nullable(),
            'cancellation_reason' => fn (Blueprint $t) => $t->text('cancellation_reason')->nullable(),
            'notes' => fn (Blueprint $t) => $t->text('notes')->nullable(),
        ]);

        if (Schema::hasTable('payout_requests')) {
            $this->addUniqueIndex('payout_requests', ['bank_reference'], 'payout_requests_bank_reference_unique');
            $this->addIndex('payout_requests', ['status', 'created_at'], 'payout_requests_status_created_at_index');
        }
    }

    private function extendPayoutAccounts(): void
    {
        $this->addColumns('payout_accounts', [
            'rejection_reason' => fn (Blueprint $t) => $t->text('rejection_reason')->nullable(),
            'last_used_at' => fn (Blueprint $t) => $t->timestamp('last_used_at')->nullable(),
        ]);
    }

    private function createPayoutItems(): void
    {
        if (Schema::hasTable('payout_items')) {
            return;
        }

        Schema::create('payout_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payout_request_id')->constrained('payout_requests')->restrictOnDelete();
            $table->foreignId('settlement_period_id')->constrained('settlement_periods')->restrictOnDelete();
            $table->bigInteger('amount_cents');
            // Equal to settlement_period_id while this payout reserves the period,
            // NULL once the reservation is released. The unique index makes a
            // settlement impossible to allocate to two active payouts.
            $table->unsignedBigInteger('active_settlement_period_id')->nullable()->unique();
            $table->timestamp('released_at')->nullable();
            $table->timestamps();

            $table->unique(['payout_request_id', 'settlement_period_id'], 'payout_items_request_settlement_unique');
            $table->index('settlement_period_id');
        });
    }

    private function createReviews(): void
    {
        if (Schema::hasTable('reviews')) {
            return;
        }

        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->morphs('reviewable');
            $table->foreignId('booking_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->string('title')->nullable();
            $table->text('comment')->nullable();
            $table->string('status', 20)->default('pending'); // pending | published | rejected
            $table->text('moderation_note')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'reviewable_type', 'reviewable_id'], 'reviews_user_reviewable_unique');
            $table->index(['reviewable_type', 'reviewable_id', 'status']);
        });
    }

    private function createPaymentWebhookEvents(): void
    {
        if (Schema::hasTable('payment_webhook_events')) {
            return;
        }

        Schema::create('payment_webhook_events', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 30);
            $table->string('event_id', 150);
            $table->string('type', 100)->nullable();
            $table->json('payload')->nullable();
            $table->boolean('signature_valid')->default(false);
            $table->string('status', 20)->default('received'); // received | processed | ignored | failed
            $table->text('error')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            $table->unique(['provider', 'event_id']);
            $table->index(['status', 'created_at']);
        });
    }

    /**
     * @param  array<string, callable(Blueprint): void>  $columns
     */
    private function addColumns(string $table, array $columns): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }

        foreach ($columns as $name => $definition) {
            if (Schema::hasColumn($table, $name)) {
                continue;
            }

            Schema::table($table, function (Blueprint $blueprint) use ($definition) {
                $definition($blueprint);
            });
        }
    }

    /**
     * @param  array<int, string>  $columns
     */
    private function addUniqueIndex(string $table, array $columns, string $name): void
    {
        $this->addIndexInternal($table, $columns, $name, true);
    }

    /**
     * @param  array<int, string>  $columns
     */
    private function addIndex(string $table, array $columns, string $name): void
    {
        $this->addIndexInternal($table, $columns, $name, false);
    }

    /**
     * @param  array<int, string>  $columns
     */
    private function addIndexInternal(string $table, array $columns, string $name, bool $unique): void
    {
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
            // Duplicate legacy data must be reconciled manually, never deleted.
        }
    }
};
