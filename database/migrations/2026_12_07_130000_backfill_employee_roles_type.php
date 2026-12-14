<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * تعبئة قيمة type للأدوار القديمة التي أنشئت قبل إضافة العمود.
 *
 * - الأدوار المرتبطة بإدارة Traway (partner_id = NULL) → admin_staff
 * - الأدوار المرتبطة بشريك (partner_id != NULL)        → partner_staff
 *
 * ملاحظة: هذا الـback-fill يفترض أن كل الأدوار القديمة كانت أدوار موظفين
 * وليست أدوار Admin/Owner (لأن دي عادة بتتعمل يدوياً أو عن طريق الـSeeder).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('employee_roles')
            ->whereNull('partner_id')
            ->update(['type' => 'admin_staff']);

        DB::table('employee_roles')
            ->whereNotNull('partner_id')
            ->update(['type' => 'partner_staff']);
    }

    public function down(): void
    {
        // لا يمكن التراجع عن back-fill — القيم السابقة لم تكن محددة
    }
};
