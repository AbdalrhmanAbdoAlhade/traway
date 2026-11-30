<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // كشوف تحويلات الشركاء — لكل شريك كشف دوري
        Schema::create('partner_payouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('partner_id')->constrained()->cascadeOnDelete();
            $table->string('reference', 20)->unique();          // PO-2026-0001
            $table->date('period_from');
            $table->date('period_to');
            $table->decimal('gross_sales', 12, 2)->default(0);  // إجمالي مبيعات الشريك في الفترة
            $table->decimal('commission_rate', 5, 2)->default(0); // نسبة عمولة المنصة %
            $table->decimal('platform_commission', 12, 2)->default(0); // المبلغ المقتطع للمنصة
            $table->decimal('net_payable', 12, 2)->default(0);  // الصافي المستحق للشريك
            $table->string('status', 20)->default('pending')->index(); // pending | paid | cancelled
            $table->timestamp('paid_at')->nullable();
            $table->string('payment_reference', 100)->nullable(); // مرجع التحويل البنكي
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['partner_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('partner_payouts');
    }
};
