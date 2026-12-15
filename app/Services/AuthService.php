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

        if ($role === null) {
            throw ValidationException::withMessages([
                'account_type' => [__('messages.invalid_credentials')],
            ]);
        }

       $user = User::with(['partner', 'employeeRole'])
    ->where('email', $data['email'])
    ->first();

        if (
            ! $user
            || ! $user->password
            || ! Hash::check($data['password'], $user->password)
            || $user->role !== $role
        ) {
            throw ValidationException::withMessages([
                'email' => [__('messages.invalid_credentials')],
            ]);
        }

        if ($user->status === UserStatus::Pending) {
            throw ValidationException::withMessages([
                'email' => [__('messages.account_pending')],
            ]);
        }

        if ($user->status === UserStatus::Suspended) {
            throw ValidationException::withMessages([
                'email' => [__('messages.account_suspended')],
            ]);
        }

        if ($user->partner_id && (! $user->partner || ! $user->partner->isActive())) {
            throw ValidationException::withMessages([
                'email' => [__('messages.partner_suspended')],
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
