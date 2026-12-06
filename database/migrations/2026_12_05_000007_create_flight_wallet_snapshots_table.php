<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * لقطات رصيد محفظة الوكالة عند Wonder Travel (AgencyBalance).
 * الدفع بيتخصم من المحفظة مسبقة الشحن، فنراقب الرصيد وحالة الحظر قبل الحجز وعلى لوحة الأدمن.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('flight_wallet_snapshots', function (Blueprint $table) {
            $table->id();
            $table->char('currency', 3)->default('EGP');
            $table->decimal('topup_balance', 14, 3)->default(0);
            $table->decimal('wallet_amount', 14, 3)->default(0);            // الرصيد المتاح للحجز
            $table->decimal('credit_limit_balance', 14, 3)->default(0);
            $table->decimal('outstanding_amount', 14, 3)->default(0);       // OdeysysOs
            $table->boolean('is_blocked')->default(false);
            $table->timestamp('fetched_at')->useCurrent()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('flight_wallet_snapshots');
    }
};