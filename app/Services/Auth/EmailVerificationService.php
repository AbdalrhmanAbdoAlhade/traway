<?php

namespace App\Services\Auth;

use App\Models\EmailVerificationCode;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class EmailVerificationService
{
    private const CODE_TTL_MINUTES = 15;
    private const MAX_ATTEMPTS = 5;

    public function sendCode(User $user): string
    {
        $code = Str::upper(Str::random(6));

        DB::transaction(function () use ($user, $code): void {
            $user->emailVerificationCodes()
                ->whereNull('verified_at')
                ->whereNull('invalidated_at')
                ->update(['invalidated_at' => now()]);

            EmailVerificationCode::query()->create([
                'user_id' => $user->id,
                'email' => $user->email,
                'code_hash' => Hash::make($code),
                'expires_at' => now()->addMinutes(self::CODE_TTL_MINUTES),
            ]);
        });

        // Connect a real mail provider before production. Raw code is for development only.
        return $code;
    }

    public function verifyCode(User $user, string $code): void
    {
        $result = DB::transaction(function () use ($user, $code): string {
            $record = $user->emailVerificationCodes()
                ->whereNull('verified_at')
                ->whereNull('invalidated_at')
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if (! $record) return 'missing';
            if ($record->expires_at->isPast()) {
                $record->forceFill(['invalidated_at' => now()])->save();
                return 'expired';
            }
            if ($record->attempts >= self::MAX_ATTEMPTS) return 'locked';
            if (! Hash::check($code, $record->code_hash)) {
                $record->increment('attempts');
                return 'invalid';
            }

            $record->forceFill(['verified_at' => now()])->save();
            $user->forceFill(['email_verified_at' => now()])->save();
            return 'verified';
        });

        if ($result !== 'verified') {
            $messages = [
                'missing' => 'No active email verification code found.',
                'expired' => 'The email verification code has expired.',
                'locked' => 'The maximum number of verification attempts has been reached.',
                'invalid' => 'The email verification code is invalid.',
            ];
            throw ValidationException::withMessages(['email_code' => [$messages[$result]]]);
        }
    }
}
