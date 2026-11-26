<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PlatformSettingsSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            'commission_company_bp' => 1000,   // 10%
            'commission_hotel_bp'   => 1500,   // 15%
            'esim_default_margin_bp'=> 3500,   // 35%
            'settlement_cycle_days' => 15,
            'max_staff_per_org'     => 15,
            'currency'              => 'USD',
        ];

        foreach ($defaults as $key => $value) {
            DB::table('platform_settings')->updateOrInsert(
                ['key' => $key],
                ['value' => json_encode($value), 'updated_at' => now(), 'created_at' => now()]
            );
        }
    }
}