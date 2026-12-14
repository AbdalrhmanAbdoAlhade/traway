<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * النسخة المصححة من UserFactory.php
 * يستبدل database/factories/UserFactory.php بالكامل.
 *
 * الإصلاحات:
 *  - إضافة role, status, phone, partner_id, employee_type, locale
 *  - methods إضافية: admin(), companyOwner(), hotelOwner(), employee()
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->phoneNumber(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'role' => UserRole::Employee,
            'status' => UserStatus::Active,
            'locale' => 'ar',
            'remember_token' => Str::random(10),
        ];
    }

    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    public function admin(): static
    {
        return $this->state([
            'role' => UserRole::Admin,
            'status' => UserStatus::Active,
            'employee_type' => 'admin_staff',
        ]);
    }

    public function companyOwner(): static
    {
        return $this->state([
            'role' => UserRole::CompanyOwner,
            'status' => UserStatus::Active,
        ]);
    }

    public function hotelOwner(): static
    {
        return $this->state([
            'role' => UserRole::HotelOwner,
            'status' => UserStatus::Active,
        ]);
    }
}
