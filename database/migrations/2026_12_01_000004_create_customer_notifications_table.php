<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * customer_notifications
 * إشعارات العميل (محلية — غير مرتبطة بـ Illuminate\Notifications\Database).
 *
 * type       : booking | payment | promotion | system | support | visa | hotel | trip | esim
 * category   : info | success | warning | error
 * priority   : low | normal | high
 *
 * العلاقة: customer 1 ↔ n notifications
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')
                ->constrained('customers')
                ->cascadeOnDelete();

            $table->string('type', 30)->default('system')->index();
            $table->string('category', 20)->default('info');
            $table->string('priority', 10)->default('normal');

            $table->string('title', 200);
            $table->text('body')->nullable();
            $table->string('action_label', 100)->nullable();        // نص زر الإجراء
            $table->string('action_url', 500)->nullable();          // رابط وجهة الإشعار
            $table->string('image_url', 500)->nullable();

            // مرجع الكيان الذي يحيل إليه الإشعار (morph)
            $table->string('notifiable_type', 100)->nullable();
            $table->unsignedBigInteger('notifiable_id')->nullable();

            $table->timestamp('read_at')->nullable()->index();
            $table->timestamp('scheduled_at')->nullable();          // جدولة الإشعار
            $table->timestamp('expires_at')->nullable();            // انتهاء صلاحية العرض

            $table->timestamps();

            $table->index(['customer_id', 'read_at'], 'cust_notif_unread');
            $table->index(['notifiable_type', 'notifiable_id'], 'notif_morph_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_notifications');
    }
};
