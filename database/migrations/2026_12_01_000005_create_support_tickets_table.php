<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * support_tickets + support_ticket_replies
 *
 * - تذكرة دعم فني من العميل (open → pending_agent → awaiting_customer → resolved → closed)
 * - ردود بين العميل وفريق الدعم (sender: customer | agent | system)
 * - يمكن ربطها بطلب/حجز معيّن (booking_ref / visa_request_ref)
 *
 * العلاقة:
 *   customer 1 ↔ n support_tickets
 *   support_ticket 1 ↔ n support_ticket_replies
 */
return new class extends Migration
{
    public function up(): void
    {
        // ===== support_tickets =====
        Schema::create('support_tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')
                ->constrained('customers')
                ->cascadeOnDelete();

            $table->string('reference', 30)->unique();              // TK-2026-000123
            $table->string('subject', 200);
            $table->text('description')->nullable();

            $table->string('category', 40)->default('general');
            // general | booking | payment | visa | hotel | trip | esim | account | refund

            $table->string('status', 30)->default('open')->index();
            // open | pending_agent | awaiting_customer | resolved | closed | reopened

            $table->string('priority', 10)->default('normal')->index();
            // low | normal | high | urgent

            // مرجع اختياري لطلب/حجز معيّن (morph)
            $table->string('related_type', 100)->nullable();
            $table->unsignedBigInteger('related_id')->nullable();

            // عيّن الموظف/الأدمن الذي يعالج التذكرة
            $table->foreignId('assigned_to')->nullable()
                ->constrained('users')->nullOnDelete();

            $table->timestamp('first_response_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamp('last_reply_at')->nullable();
            $table->unsignedInteger('replies_count')->default(0);
            $table->unsignedInteger('customer_rating')->nullable(); // 1..5 (تقييم بعد الإغلاق)
            $table->string('customer_feedback', 500)->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['customer_id', 'status'], 'ticket_cust_status');
            $table->index(['assigned_to', 'status'], 'ticket_assign_status');
            $table->index(['related_type', 'related_id'], 'ticket_morph_idx');
        });

        // ===== support_ticket_replies =====
        Schema::create('support_ticket_replies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('support_ticket_id')
                ->constrained('support_tickets')
                ->cascadeOnDelete();

            $table->string('sender_type', 20)->default('customer');
            // customer | agent | system

            $table->foreignId('customer_id')->nullable()
                ->constrained('customers')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()           // الموظف المُجيب
                ->constrained('users')->nullOnDelete();

            $table->text('body');
            $table->string('attachment_path', 255)->nullable();
            $table->boolean('is_internal_note')->default(false);  // ملاحظة داخلية بين الموظفين

            // تغيير الحالة المرافق للرد (اختياري)
            $table->string('status_after', 30)->nullable();
            $table->string('priority_after', 10)->nullable();

            $table->timestamps();

            $table->index(['support_ticket_id', 'sender_type'], 'reply_ticket_sender');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('support_ticket_replies');
        Schema::dropIfExists('support_tickets');
    }
};
