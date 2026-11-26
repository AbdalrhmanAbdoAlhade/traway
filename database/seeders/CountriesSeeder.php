<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CountriesSeeder extends Seeder
{
    public function run(): void
    {
        if (! Schema::hasTable('countries')) {
            $this->command?->warn('countries table not found — run `php artisan migrate` first.');
            return;
        }

        $countries = [
            ['code' => 'EG', 'name_ar' => 'مصر',           'name_en' => 'Egypt'],
            ['code' => 'SA', 'name_ar' => 'السعودية',       'name_en' => 'Saudi Arabia'],
            ['code' => 'AE', 'name_ar' => 'الإمارات',       'name_en' => 'United Arab Emirates'],
            ['code' => 'TR', 'name_ar' => 'تركيا',          'name_en' => 'Turkey'],
            ['code' => 'GB', 'name_ar' => 'بريطانيا',       'name_en' => 'United Kingdom'],
            ['code' => 'US', 'name_ar' => 'أمريكا',         'name_en' => 'United States'],
            ['code' => 'FR', 'name_ar' => 'فرنسا',          'name_en' => 'France'],
            ['code' => 'DE', 'name_ar' => 'ألمانيا',        'name_en' => 'Germany'],
            ['code' => 'IT', 'name_ar' => 'إيطاليا',        'name_en' => 'Italy'],
            ['code' => 'ES', 'name_ar' => 'إسبانيا',        'name_en' => 'Spain'],
            ['code' => 'GR', 'name_ar' => 'اليونان',        'name_en' => 'Greece'],
            ['code' => 'TH', 'name_ar' => 'تايلاند',        'name_en' => 'Thailand'],
            ['code' => 'MY', 'name_ar' => 'ماليزيا',        'name_en' => 'Malaysia'],
            ['code' => 'ID', 'name_ar' => 'إندونيسيا',      'name_en' => 'Indonesia'],
            ['code' => 'JP', 'name_ar' => 'اليابان',        'name_en' => 'Japan'],
            ['code' => 'CH', 'name_ar' => 'سويسرا',         'name_en' => 'Switzerland'],
            ['code' => 'AT', 'name_ar' => 'النمسا',         'name_en' => 'Austria'],
            ['code' => 'NL', 'name_ar' => 'هولندا',         'name_en' => 'Netherlands'],
            ['code' => 'BE', 'name_ar' => 'بلجيكا',         'name_en' => 'Belgium'],
            ['code' => 'CA', 'name_ar' => 'كندا',           'name_en' => 'Canada'],
            ['code' => 'AU', 'name_ar' => 'أستراليا',      'name_en' => 'Australia'],
            ['code' => 'MA', 'name_ar' => 'المغرب',         'name_en' => 'Morocco'],
            ['code' => 'TN', 'name_ar' => 'تونس',           'name_en' => 'Tunisia'],
            ['code' => 'JO', 'name_ar' => 'الأردن',         'name_en' => 'Jordan'],
            ['code' => 'LB', 'name_ar' => 'لبنان',          'name_en' => 'Lebanon'],
        ];

        foreach ($countries as $c) {
            DB::table('countries')->updateOrInsert(
                ['code' => $c['code']],
                [
                    'name_ar'    => json_encode(['ar' => $c['name_ar'], 'en' => $c['name_en']], JSON_UNESCAPED_UNICODE),
                    'name_en'    => json_encode(['ar' => $c['name_ar'], 'en' => $c['name_en']], JSON_UNESCAPED_UNICODE),
                    'is_active'  => true,
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
        }

        $this->command?->info('Countries seeded: ' . count($countries));
    }
}