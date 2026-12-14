<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * تحويل الحقول النصية اللي محتاجة ترجمة لأعمدة منفصلة (ar/en).
 *
 * الجداول اللي بتتعدّل:
 *   - partners            : name, city
 *   - hotels              : name, city, address, description, cancellation_policy
 *   - room_types          : name, bed_type
 *   - trips               : name, destination, description, meeting_time
 *   - visa_countries      : name
 *   - visa_types          : name
 *   - visa_documents      : name
 *   - visa_offerings      : name
 *   - company_profiles    : about
 *
 * الاستراتيجية:
 *   1) نضيف name_ar + name_en (و city_ar, city_en, ... إلخ) كـ nullable
 *   2) ننسخ القيمة القديمة في name → name_ar (افتراضياً الداتا الموجودة عربي)
 *   3) نسيب name_ar = القيمة القديمة، name_en = '' (فاضي — يُملأ بعدين)
 *   4) نمسح عمود name القديم (لو مش محتاجينه للتوافق)
 *
 * ملاحظة: لو فيه داتا بالإنجليزي أصلاً، عدّل السكربت بنفسك قبل التشغيل.
 */
return new class () extends Migration {
    private array $plan = [
        'partners' => [
            ['old' => 'name', 'ar' => 'name_ar', 'en' => 'name_en', 'type' => 'string', 'length' => 150],
            ['old' => 'city', 'ar' => 'city_ar', 'en' => 'city_en', 'type' => 'string', 'length' => 100],
        ],
        'hotels' => [
            ['old' => 'name',        'ar' => 'name_ar',                  'en' => 'name_en',                  'type' => 'string', 'length' => 255],
            ['old' => 'city',        'ar' => 'city_ar',                  'en' => 'city_en',                  'type' => 'string', 'length' => 100],
            ['old' => 'address',     'ar' => 'address_ar',               'en' => 'address_en',               'type' => 'text',   'length' => null],
            ['old' => 'description', 'ar' => 'description_ar',           'en' => 'description_en',           'type' => 'text',   'length' => null],
            ['old' => 'cancellation_policy', 'ar' => 'cancellation_policy_ar', 'en' => 'cancellation_policy_en', 'type' => 'text', 'length' => null],
        ],
        'room_types' => [
            ['old' => 'name',     'ar' => 'name_ar',     'en' => 'name_en',     'type' => 'string', 'length' => 100],
            ['old' => 'bed_type', 'ar' => 'bed_type_ar', 'en' => 'bed_type_en', 'type' => 'string', 'length' => 100],
        ],
        'trips' => [
            ['old' => 'name',         'ar' => 'name_ar',         'en' => 'name_en',         'type' => 'string', 'length' => 150],
            ['old' => 'destination',  'ar' => 'destination_ar',  'en' => 'destination_en',  'type' => 'string', 'length' => 150],
            ['old' => 'description',  'ar' => 'description_ar',  'en' => 'description_en',  'type' => 'text',   'length' => null],
            ['old' => 'meeting_time', 'ar' => 'meeting_time_ar', 'en' => 'meeting_time_en', 'type' => 'string', 'length' => 100],
        ],
        'visa_countries' => [
            ['old' => 'name', 'ar' => 'name_ar', 'en' => 'name_en', 'type' => 'string', 'length' => 100],
        ],
        'visa_types' => [
            ['old' => 'name', 'ar' => 'name_ar', 'en' => 'name_en', 'type' => 'string', 'length' => 100],
        ],
        'visa_documents' => [
            ['old' => 'name', 'ar' => 'name_ar', 'en' => 'name_en', 'type' => 'string', 'length' => 100],
        ],
        'visa_offerings' => [
            ['old' => 'name', 'ar' => 'name_ar', 'en' => 'name_en', 'type' => 'string', 'length' => 100],
        ],
        'company_profiles' => [
            ['old' => 'about', 'ar' => 'about_ar', 'en' => 'about_en', 'type' => 'text', 'length' => null],
        ],
    ];

    public function up(): void
    {
        // لو فيه جدول مش موجود، نتخطاه بهدوء
        foreach ($this->plan as $table => $columns) {
            if (! Schema::hasTable($table)) {
                echo "تخطيت {$table} (مش موجود)\n";
                continue;
            }

            foreach ($columns as $col) {
                $this->migrateColumn($table, $col);
            }
        }
    }

    public function down(): void
    {
        foreach ($this->plan as $table => $columns) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            // نرجع القيمة من name_ar لـ name، وبعدها نمسح الأعمدة الجديدة
            foreach ($columns as $col) {
                if (Schema::hasColumn($table, $col['old']) && Schema::hasColumn($table, $col['ar'])) {
                    DB::table($table)
                        ->whereNull($col['old'])
                        ->orWhere($col['old'], '')
                        ->update([$col['old'] => DB::raw($col['ar'])]);
                }

                Schema::table($table, function (Blueprint $t) use ($col) {
                    if (Schema::hasColumn($t->getTable(), $col['ar'])) {
                        $t->dropColumn($col['ar']);
                    }
                    if (Schema::hasColumn($t->getTable(), $col['en'])) {
                        $t->dropColumn($col['en']);
                    }
                });
            }
        }
    }

    private function migrateColumn(string $table, array $col): void
    {
        // 1) لو العمود القديم مش موجود، نتخطى
        if (! Schema::hasColumn($table, $col['old'])) {
            echo "تخطيت {$table}.{$col['old']} (مش موجود)\n";
            return;
        }

        // 2) نضيف name_ar + name_en لو مش موجودين
        Schema::table($table, function (Blueprint $t) use ($col) {
            if (! Schema::hasColumn($t->getTable(), $col['ar'])) {
                if ($col['type'] === 'string') {
                    $t->string($col['ar'], $col['length'])->nullable()->after($col['old']);
                } else {
                    $t->text($col['ar'])->nullable()->after($col['old']);
                }
            }
            if (! Schema::hasColumn($t->getTable(), $col['en'])) {
                if ($col['type'] === 'string') {
                    $t->string($col['en'], $col['length'])->nullable()->after($col['ar']);
                } else {
                    $t->text($col['en'])->nullable()->after($col['ar']);
                }
            }
        });

        // 3) ننسخ القيمة القديمة في name_ar (للو الـ record لسه فاضي)
        DB::table($table)
            ->whereNull($col['ar'])
            ->whereNotNull($col['old'])
            ->where($col['old'], '!=', '')
            ->update([$col['ar'] => DB::raw($col['old'])]);

        echo "تم: {$table}.{$col['old']} → {$col['ar']} + {$col['en']}\n";
    }
};