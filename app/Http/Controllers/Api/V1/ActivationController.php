<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ActivateAccountRequest;
use App\Services\AccountActivationService;
use Illuminate\Http\JsonResponse;

class ActivationController extends Controller
{
    public function __construct(private readonly AccountActivationService $activationService)
    {
    }

    public function show(string $token): JsonResponse
    {
        $activation = $this->activationService->inspect($token);

        return response()->json([
            'data' => [
                'name' => $activation->user->name,
                'email' => $activation->user->email,
                'expires_at' => $activation->expires_at,
            ],
        ]);
    }

    public function activate(ActivateAccountRequest $request): JsonResponse
    {
        $this->activationService->activate(
            $request->validated('token'),
            $request->validated('password')
        );

        return response()->json(['message' => 'تم تفعيل حسابك بنجاح، سجّل دخولك الآن.']);
    }
}
