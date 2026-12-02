<?php

namespace App\Services;

use App\Enums\UserStatus;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;

class PasswordResetService
{
    public function sendLink(string $email): void
    {
        // الرد دايماً واحد من الـ Controller عشان منكشفش هل الإيميل موجود ولا لأ
        Password::sendResetLink([
            'email' => $email,
            'status' => UserStatus::Active->value,
        ]);
    }

    public function reset(array $data): void
    {
        $status = Password::reset(
            [
                'email' => $data['email'],
                'password' => $data['password'],
                'password_confirmation' => $data['password_confirmation'],
                'token' => $data['token'],
            ],
            function ($user, string $password) {
                $user->forceFill(['password' => $password])->save();
                $user->tokens()->delete();

                event(new PasswordReset($user));
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages([
                'token' => ['رابط إعادة التعيين غير صالح أو منتهي.'],
            ]);
        }
    }
}
