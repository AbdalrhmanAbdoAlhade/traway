<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** الجدول => [العمود => الجدول المرجعي] */
    private array $foreignKeys = [
        'partner_payouts' => ['partner_id' => 'partners'],
        'bookings'        => ['partner_id' => 'partners', 'trip_id' => 'trips'],
        'hotel_bookings'  => ['partner_id' => 'partners', 'room_type_id' => 'room_types'],
        'visa_requests'   => ['partner_id' => 'partners'],
        'esim_orders'     => ['esim_package_id' => 'esim_packages'],
    ];

    public function up(): void
    {
        foreach ($this->foreignKeys as $table => $columns) {
            Schema::table($table, function (Blueprint $t) use ($columns) {
                foreach ($columns as $column => $references) {
                    $t->dropForeign([$column]);
                    $t->foreign($column)->references('id')->on($references)->restrictOnDelete();
                }
            });
        }
    }

    public function down(): void
    {
        foreach ($this->foreignKeys as $table => $columns) {
            Schema::table($table, function (Blueprint $t) use ($columns) {
                foreach ($columns as $column => $references) {
                    $t->dropForeign([$column]);
                    $t->foreign($column)->references('id')->on($references)->cascadeOnDelete();
                }
            });
        }
    }
};
