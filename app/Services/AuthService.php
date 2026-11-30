<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthService
{
    public function login(array $data): array
    {
        $role = UserRole::fromAccountType($data['account_type']);

        $user = User::with('partner')->where('email', $data['email'])->first();

        if (
            ! $user
            || ! $user->password
            || ! Hash::check($data['password'], $user->password)
            || $user->role !== $role
        ) {
            throw ValidationException::withMessages([
                'email' => ['بيانات الدخول غير صحيحة أو نوع الحساب غير مطابق.'],
            ]);
        }

        if ($user->status === UserStatus::Pending) {
            throw ValidationException::withMessages([
                'email' => ['الحساب لم يتم تفعيله بعد. افتح رابط التفعيل المرسل على بريدك.'],
            ]);
        }

        if ($user->status === UserStatus::Suspended) {
            throw ValidationException::withMessages([
                'email' => ['هذا الحساب موقوف. تواصل مع إدارة Traway.'],
            ]);
        }

        if ($user->partner_id && ! $user->partner->isActive()) {
            throw ValidationException::withMessages([
                'email' => ['حساب الشركة / الفندق موقوف. تواصل مع إدارة Traway.'],
            ]);
        }

        $remember = (bool) ($data['remember'] ?? false);

        $token = $user->createToken(
            'api',
            ['*'],
            $remember ? now()->addDays(30) : now()->addDay()
        )->plainTextToken;

        $user->forceFill(['last_login_at' => now()])->save();

        return ['user' => $user, 'token' => $token];
    }

    public function logout(User $user): void
    {
        $user->currentAccessToken()?->delete();
    }
}
