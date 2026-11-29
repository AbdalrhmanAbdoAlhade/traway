<?php

namespace App\Services\Auth;

use App\Models\Membership;
use App\Models\Organization;
use App\Models\User;
use App\Services\Authorization\AuthorizationService;
use App\Services\Authorization\TenantResolver;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\NewAccessToken;

class AuthService
{
    public function __construct(
        private readonly PhoneVerificationService $phoneVerification,
        private readonly EmailVerificationService $emailVerification,
        private readonly AuthorizationService $authz,
        private readonly TenantResolver $tenants,
    ) {}

    /** @return array{user: User, email_code: string, phone_code: ?string} */
    public function register(array $data): array
    {
        return DB::transaction(function () use ($data): array {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'password' => Hash::make($data['password']),
                'status' => 'active',
            ]);

            $phoneCode = filled($user->phone)
                ? $this->phoneVerification->sendCode($user)
                : null;

            $emailCode = $this->emailVerification->sendCode($user);

            return ['user' => $user, 'email_code' => $emailCode, 'phone_code' => $phoneCode];
        });
    }

    public function login(string $email, string $password, string $deviceName = 'api'): NewAccessToken
    {
        $user = User::where('email', $email)->first();

        if (! $user || ! Hash::check($password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        if (! $user->isActive()) {
            throw ValidationException::withMessages([
                'email' => ['This account is not active.'],
            ]);
        }

        if (! $user->hasVerifiedEmail()) {
            throw ValidationException::withMessages([
                'email' => ['Please verify your email before logging in.'],
            ]);
        }

        if (filled($user->phone) && ! $user->hasVerifiedPhone()) {
            throw ValidationException::withMessages([
                'phone' => ['Please verify your phone number before logging in.'],
            ]);
        }

        $user->forceFill(['last_login_at' => now()])->save();
        $token = $user->createToken($deviceName);
        $memberships = $this->activeMemberships($user);

        if ($memberships->count() === 1) {
            $token->accessToken->forceFill([
                'membership_id' => $memberships->first()->getKey(),
            ])->save();
        }

        return $token;
    }

    public function createVerifiedRegistrationToken(User $user, string $deviceName = 'api'): NewAccessToken
    {
        if (! $user->isActive() || ! $user->hasVerifiedEmail()
            || (filled($user->phone) && ! $user->hasVerifiedPhone())) {
            throw ValidationException::withMessages([
                'verification' => ['Complete the required OTP verification before receiving an access token.'],
            ]);
        }

        $user->forceFill(['last_login_at' => now()])->save();
        $token = $user->createToken($deviceName);
        $memberships = $this->activeMemberships($user);

        if ($memberships->count() === 1) {
            $token->accessToken->forceFill([
                'membership_id' => $memberships->first()->getKey(),
            ])->save();
        }

        return $token;
    }

    public function switchOrganization(User $user, int $organizationId): NewAccessToken
    {
        $membership = $this->authz->activeMembership($user, $organizationId);

        if ($membership === null) {
            throw ValidationException::withMessages([
                'organization_id' => ['You do not have an active membership in this organization.'],
            ]);
        }

        $current = $user->currentAccessToken();
        $token = $user->createToken($current?->name ?? 'api');
        $token->accessToken->forceFill(['membership_id' => $membership->getKey()])->save();
        $current?->delete();
        $this->tenants->forget($user);

        return $token;
    }

    /** @return Collection<int, Membership> */
    public function activeMemberships(User $user): Collection
    {
        return Membership::query()
            ->with('organization')
            ->where('user_id', $user->getKey())
            ->where('status', Membership::STATUS_ACTIVE)
            ->whereHas('organization', fn ($query) => $query->where('status', Organization::STATUS_ACTIVE))
            ->get();
    }

    public function logout(User $user): void
    {
        $user->currentAccessToken()?->delete();
    }
}
