<?php

namespace App\Services\Auth;

use App\Models\PhoneVerificationCode;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class PhoneVerificationService
{
    private const CODE_TTL_MINUTES = 5;
    private const MAX_ATTEMPTS = 5;

    public function sendCode(User $user): string
    {
        if (blank($user->phone)) {
            throw ValidationException::withMessages([
                'phone' => ['A phone number is required for phone verification.'],
            ]);
        }

        $code = (string) random_int(100000, 999999);

        DB::transaction(function () use ($user, $code): void {
            $user->phoneVerificationCodes()
                ->whereNull('verified_at')
                ->whereNull('invalidated_at')
                ->update(['invalidated_at' => now()]);

            PhoneVerificationCode::query()->create([
                'user_id' => $user->id,
                'phone' => $user->phone,
                'channel' => 'sms',
                'code_hash' => Hash::make($code),
                'expires_at' => now()->addMinutes(self::CODE_TTL_MINUTES),
            ]);
        });

        // Connect the SMS provider here. The raw code is returned only for controlled development use.
        return $code;
    }

    public function verifyCode(User $user, string $code): void
    {
        $result = DB::transaction(function () use ($user, $code): string {
            $record = $user->phoneVerificationCodes()
                ->whereNull('verified_at')
                ->whereNull('invalidated_at')
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if (! $record) {
                return 'missing';
            }

            if ($record->expires_at->isPast()) {
                $record->forceFill(['invalidated_at' => now()])->save();

                return 'expired';
            }

            if ($record->attempts >= self::MAX_ATTEMPTS) {
                return 'locked';
            }

            if (! Hash::check($code, $record->code_hash)) {
                $record->increment('attempts');

                return 'invalid';
            }

            $record->forceFill(['verified_at' => now()])->save();
            $user->forceFill(['phone_verified_at' => now()])->save();

            return 'verified';
        });

        if ($result !== 'verified') {
            $messages = [
                'missing' => 'No active phone verification code found.',
                'expired' => 'The phone verification code has expired.',
                'locked' => 'The maximum number of verification attempts has been reached.',
                'invalid' => 'The phone verification code is invalid.',
            ];

            throw ValidationException::withMessages([
                'phone_code' => [$messages[$result] ?? 'Phone verification failed.'],
            ]);
        }
    }
}
