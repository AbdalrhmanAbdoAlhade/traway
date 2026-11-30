<?php

namespace Database\Seeders;

use App\Enums\PartnerType;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\EmployeeRole;
use App\Models\Partner;
use App\Models\User;
use App\Support\Permissions;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * النسخة المصححة من DatabaseSeeder.php
 * يستبدل database/seeders/DatabaseSeeder.php بالكامل.
 *
 * بينشئ:
 *  1) المستخدم admin الرئيسي (أحمد سامي)
 *  2) أدوار النظام (system roles) لإدارة Traway — مشرف محتوى / مالية / دعم
 *  3) شركة سياحة نموذجية + فندق نموذجي مع مالكيهم
 *  4) أدوار مخصصة للشركة (محاسب / أخصائي حجوزات / أخصائي تأشيرات)
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // ===== 1) المستخدم admin الرئيسي =====
        $admin = User::create([
            'name' => 'أحمد سامي',
            'email' => 'admin@traway.com',
            'phone' => '+201000000001',
            'password' => Hash::make('password'),
            'role' => UserRole::Admin,
            'status' => UserStatus::Active,
            'email_verified_at' => now(),
            'locale' => 'ar',
        ]);

        // ===== 2) أدوار النظام (is_system = true, partner_id = null) =====
        // هذه الأدوار تظهر في شاشة "الأدوار والصلاحيات" في الإدارة
        $this->seedSystemRoles();

        // ===== 3) شركة سياحة نموذجية =====
        $company = Partner::create([
            'type' => PartnerType::TourismCompany,
            'name' => 'نيل تورز',
            'city' => 'القاهرة',
            'status' => 'active',
            'commission_rate' => 10.00,
        ]);

        $companyOwner = User::create([
            'name' => 'منى عادل',
            'email' => 'owner@niletours.com',
            'phone' => '+201000000002',
            'password' => Hash::make('password'),
            'role' => UserRole::CompanyOwner,
            'partner_id' => $company->id,
            'status' => UserStatus::Active,
            'email_verified_at' => now(),
            'locale' => 'ar',
        ]);

        // أدوار الشركة النموذجية
        $this->seedCompanyRoles($company);

        // ===== 4) فندق نموذجي =====
        $hotel = Partner::create([
            'type' => PartnerType::Hotel,
            'name' => 'فندق النيل',
            'city' => 'الأقصر',
            'status' => 'active',
            'commission_rate' => 15.00,
        ]);

        User::create([
            'name' => 'كريم فؤاد',
            'email' => 'owner@nilehotel.com',
            'phone' => '+201000000003',
            'password' => Hash::make('password'),
            'role' => UserRole::HotelOwner,
            'partner_id' => $hotel->id,
            'status' => UserStatus::Active,
            'email_verified_at' => now(),
            'locale' => 'ar',
        ]);
    }

    private function seedSystemRoles(): void
    {
        // مشرف المحتوى
        EmployeeRole::create([
            'partner_id' => null,
            'name' => ['ar' => 'مشرف محتوى', 'en' => 'Content Supervisor'],
            'permissions' => [
                'trips_hotels' => ['view', 'add', 'edit', 'delete'],
                'bookings' => ['view', 'approve'],
                'visa_catalog' => ['view', 'add', 'edit'],
                'customers' => ['view'],
                'roles' => ['view'],
            ],
            'is_system' => true,
            'created_by' => User::where('role', UserRole::Admin)->first()?->id,
        ]);

        // المسؤول المالي
        EmployeeRole::create([
            'partner_id' => null,
            'name' => ['ar' => 'المسؤول المالي', 'en' => 'Finance Officer'],
            'permissions' => [
                'finance' => ['view', 'add', 'edit', 'approve', 'export'],
                'bookings' => ['view', 'export'],
                'partners' => ['view'],
            ],
            'is_system' => true,
            'created_by' => User::where('role', UserRole::Admin)->first()?->id,
        ]);

        // أخصائي دعم العملاء
        EmployeeRole::create([
            'partner_id' => null,
            'name' => ['ar' => 'أخصائي دعم العملاء', 'en' => 'Customer Support'],
            'permissions' => [
                'customers' => ['view', 'edit'],
                'bookings' => ['view'],
            ],
            'is_system' => true,
            'created_by' => User::where('role', UserRole::Admin)->first()?->id,
        ]);
    }

    private function seedCompanyRoles(Partner $company): void
    {
        // محاسب
        EmployeeRole::create([
            'partner_id' => $company->id,
            'name' => ['ar' => 'محاسب', 'en' => 'Accountant'],
            'permissions' => [
                'finance' => ['view', 'export'],
                'bookings' => ['view'],
            ],
            'is_system' => false,
            'created_by' => User::where('partner_id', $company->id)->first()?->id,
        ]);

        // أخصائي حجوزات
        EmployeeRole::create([
            'partner_id' => $company->id,
            'name' => ['ar' => 'أخصائي حجوزات', 'en' => 'Booking Specialist'],
            'permissions' => [
                'trips' => ['view'],
                'bookings' => ['view', 'add', 'edit'],
                'visa_requests' => ['view'],
            ],
            'is_system' => false,
            'created_by' => User::where('partner_id', $company->id)->first()?->id,
        ]);

        // أخصائي تأشيرات
        EmployeeRole::create([
            'partner_id' => $company->id,
            'name' => ['ar' => 'أخصائي تأشيرات', 'en' => 'Visa Specialist'],
            'permissions' => [
                'visa_requests' => ['view', 'add', 'edit'],
                'trips' => ['view'],
            ],
            'is_system' => false,
            'created_by' => User::where('partner_id', $company->id)->first()?->id,
        ]);
    }
}
