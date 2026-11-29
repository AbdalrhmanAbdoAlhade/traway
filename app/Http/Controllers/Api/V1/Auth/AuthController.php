<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\ResendRegistrationRequest;
use App\Http\Requests\Auth\SwitchOrganizationRequest;
use App\Http\Requests\Auth\VerifyRegistrationRequest;
use App\Http\Resources\UserResource;
use App\Models\Membership;
use App\Models\User;
use App\Services\Auth\AuthService;
use App\Services\Auth\EmailVerificationService;
use App\Services\Auth\PhoneVerificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function __construct(
        private readonly AuthService $authService,
        private readonly EmailVerificationService $emailVerification,
        private readonly PhoneVerificationService $phoneVerification,
    ) {}

    public function register(RegisterRequest $request): JsonResponse
    {
        $registration = $this->authService->register($request->validated());
        $user = $registration['user'];

        $response = [
            'message' => 'Registration created. Verify the OTP codes to activate login.',
            'requires_verification' => true,
            'user' => new UserResource($user),
            'verification' => [
                'email' => ['required' => true, 'expires_in_minutes' => 15],
                'phone' => [
                    'required' => filled($user->phone),
                    'expires_in_minutes' => filled($user->phone) ? 5 : null,
                ],
                'verify_endpoint' => '/api/v1/auth/verify-registration',
            ],
        ];

        if (config('services.otp.expose_debug_codes', false)) {
            $response['debug_codes'] = [
                'email' => $registration['email_code'],
                'phone' => $registration['phone_code'],
            ];
        }

        return response()->json($response, 201);
    }

    public function resendRegistration(ResendRegistrationRequest $request): JsonResponse
    {
        $user = User::query()->where('email', $request->validated('email'))->firstOrFail();

        if ($user->hasVerifiedEmail() && (! filled($user->phone) || $user->hasVerifiedPhone())) {
            return response()->json(['message' => 'This account is already verified.'], 409);
        }

        $emailCode = $user->hasVerifiedEmail()
            ? null
            : $this->emailVerification->sendCode($user);

        $phoneCode = filled($user->phone) && ! $user->hasVerifiedPhone()
            ? $this->phoneVerification->sendCode($user)
            : null;

        $response = [
            'message' => 'New verification codes have been issued.',
            'verification' => [
                'email' => ['required' => ! $user->hasVerifiedEmail(), 'expires_in_minutes' => 15],
                'phone' => ['required' => filled($user->phone) && ! $user->hasVerifiedPhone(), 'expires_in_minutes' => 5],
            ],
        ];

        if (config('services.otp.expose_debug_codes', false)) {
            $response['debug_codes'] = ['email' => $emailCode, 'phone' => $phoneCode];
        }

        return response()->json($response);
    }

    public function verifyRegistration(VerifyRegistrationRequest $request): JsonResponse
    {
        $data = $request->validated();
        $user = User::query()->where('email', $data['email'])->firstOrFail();

        if (! $user->hasVerifiedEmail()) {
            if (blank($data['email_code'] ?? null)) {
                throw ValidationException::withMessages([
                    'email_code' => ['The email verification code is required.'],
                ]);
            }

            $this->emailVerification->verifyCode($user, $data['email_code']);
        }

        if (filled($user->phone) && ! $user->hasVerifiedPhone()) {
            if (blank($data['phone_code'] ?? null)) {
                throw ValidationException::withMessages([
                    'phone_code' => ['The phone verification code is required.'],
                ]);
            }

            $this->phoneVerification->verifyCode($user, $data['phone_code']);
        }

        $token = $this->authService->createVerifiedRegistrationToken(
            $user->fresh(),
            $data['device_name'] ?? 'api'
        );

        return response()->json([
            'message' => 'Registration verified successfully.',
            'token' => $token->plainTextToken,
            'user' => new UserResource($user->fresh()),
            'organization_id' => $token->accessToken->membership_id
                ? Membership::query()->whereKey($token->accessToken->membership_id)->value('organization_id')
                : null,
            'memberships' => $this->membershipsPayload($user),
        ]);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $token = $this->authService->login(
            $request->validated('email'),
            $request->validated('password'),
            $request->validated('device_name', 'api')
        );

        /** @var User $user */
        $user = $token->accessToken->tokenable;

        return response()->json([
            'message' => 'Logged in successfully.',
            'token' => $token->plainTextToken,
            'user' => new UserResource($user),
            'organization_id' => $token->accessToken->membership_id
                ? Membership::query()->whereKey($token->accessToken->membership_id)->value('organization_id')
                : null,
            'memberships' => $this->membershipsPayload($user),
        ]);
    }

    public function switchOrganization(SwitchOrganizationRequest $request): JsonResponse
    {
        $token = $this->authService->switchOrganization(
            $request->user(),
            (int) $request->validated('organization_id')
        );

        return response()->json([
            'message' => 'Organization switched successfully.',
            'token' => $token->plainTextToken,
            'organization_id' => (int) $request->validated('organization_id'),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $this->authService->logout($request->user());

        return response()->json(['message' => 'Logged out successfully.']);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'user' => new UserResource($request->user()),
            'memberships' => $this->membershipsPayload($request->user()),
        ]);
    }

    /** @return array<int, array<string, mixed>> */
    private function membershipsPayload(User $user): array
    {
        return $this->authService->activeMemberships($user)
            ->map(fn (Membership $membership) => [
                'membership_id' => $membership->getKey(),
                'organization_id' => $membership->organization_id,
                'organization_name' => $membership->organization?->name,
                'organization_type' => $membership->organization?->type,
                'is_owner' => (bool) $membership->is_owner,
            ])
            ->values()
            ->all();
    }
}
