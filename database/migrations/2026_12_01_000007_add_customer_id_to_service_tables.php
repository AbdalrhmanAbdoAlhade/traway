<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** الجدول => عمود الإيميل المستخدم حاليًا للربط */
    private array $tables = [
        'bookings'        => 'client_email',
        'hotel_bookings'  => 'guest_email',
        'visa_requests'   => 'client_email',
        'flight_bookings' => 'client_email',
        'esim_orders'     => 'client_email',
    ];

    public function up(): void
    {
        foreach ($this->tables as $table => $emailColumn) {
            Schema::table($table, function (Blueprint $t) {
                $t->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            });

            DB::table($table)
                ->whereNull('customer_id')
                ->whereNotNull($emailColumn)
                ->update([
                    'customer_id' => DB::raw(
                        "(select c.id from customers c where c.email = {$table}.{$emailColumn} and c.deleted_at is null limit 1)"
                    ),
                ]);
        }
    }

    public function down(): void
    {
        foreach (array_keys($this->tables) as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->dropConstrainedForeignId('customer_id');
            });
        }
    }
};
