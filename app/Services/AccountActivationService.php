<?php

namespace App\Services;

use App\Enums\UserStatus;
use App\Models\AccountActivation;
use App\Models\User;
use App\Notifications\ActivateAccountNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AccountActivationService
{
    private const EXPIRY_HOURS = 72;

    public function sendInvitation(User $user): void
    {
        $plainToken = Str::random(64);

        DB::transaction(function () use ($user, $plainToken) {
            AccountActivation::where('user_id', $user->id)
                ->whereNull('used_at')
                ->delete();

            AccountActivation::create([
                'user_id' => $user->id,
                'token_hash' => hash('sha256', $plainToken),
                'expires_at' => now()->addHours(self::EXPIRY_HOURS),
            ]);
        });

        $user->notify(new ActivateAccountNotification($plainToken));
    }

    public function inspect(string $plainToken): AccountActivation
    {
        $activation = AccountActivation::with('user')
            ->where('token_hash', hash('sha256', $plainToken))
            ->whereNull('used_at')
            ->where('expires_at', '>', now())
            ->first();

        if (! $activation) {
            throw ValidationException::withMessages([
                'token' => ['رابط التفعيل غير صالح أو منتهي.'],
            ]);
        }

        return $activation;
    }

    public function activate(string $plainToken, string $password): User
    {
        $activation = $this->inspect($plainToken);

        return DB::transaction(function () use ($activation, $password) {
            $user = $activation->user;

            $user->forceFill([
                'password' => $password,
                'status' => UserStatus::Active,
                'email_verified_at' => now(),
            ])->save();

            $activation->update(['used_at' => now()]);

            return $user;
        });
    }
}
