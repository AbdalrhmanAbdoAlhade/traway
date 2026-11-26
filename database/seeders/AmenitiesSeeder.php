<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AmenitiesSeeder extends Seeder
{
    public function run(): void
    {
        // ملاحظة: هيشتغل فقط لو جدول amenities موجود.
        // لو الـ amenities مخزّنة JSON في hotels، تجاهل الـ seeder ده.
        if (! \Schema::hasTable('amenities')) {
            $this->command?->warn('amenities table not found — skipping.');
            return;
        }

        $items = [
            ['key' => 'wifi',             'name_ar' => 'واي فاي',                'name_en' => 'Wi-Fi'],
            ['key' => 'pool',             'name_ar' => 'حمام سباحة',             'name_en' => 'Pool'],
            ['key' => 'spa',              'name_ar' => 'سبا',                    'name_en' => 'Spa'],
            ['key' => 'gym',              'name_ar' => 'جيم',                    'name_en' => 'Gym'],
            ['key' => 'kids_club',        'name_ar' => 'نادي أطفال',              'name_en' => 'Kids Club'],
            ['key' => 'restaurant',       'name_ar' => 'مطعم',                   'name_en' => 'Restaurant'],
            ['key' => 'room_service_24',  'name_ar' => 'خدمة غرف 24 ساعة',      'name_en' => '24h Room Service'],
            ['key' => 'airport_transfer', 'name_ar' => 'نقل من المطار',           'name_en' => 'Airport Transfer'],
            ['key' => 'breakfast',        'name_ar' => 'إفطار',                  'name_en' => 'Breakfast'],
            ['key' => 'parking',          'name_ar' => 'مواقف سيارات',            'name_en' => 'Parking'],
            ['key' => 'laundry',          'name_ar' => 'غسيل ملابس',              'name_en' => 'Laundry'],
            ['key' => 'concierge',        'name_ar' => 'كونسيرج',                 'name_en' => 'Concierge'],
            ['key' => 'business_center',  'name_ar' => 'مركز أعمال',              'name_en' => 'Business Center'],
            ['key' => 'beach_access',     'name_ar' => 'وصول للشاطئ',            'name_en' => 'Beach Access'],
        ];

        foreach ($items as $item) {
            DB::table('amenities')->updateOrInsert(
                ['key' => $item['key']],
                $item + ['created_at' => now(), 'updated_at' => now()]
            );
        }
    }
}