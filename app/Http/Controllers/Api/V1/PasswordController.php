<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Services\PasswordResetService;
use Illuminate\Http\JsonResponse;

class PasswordController extends Controller
{
    public function __construct(private readonly PasswordResetService $passwordResetService)
    {
    }

    public function forgot(ForgotPasswordRequest $request): JsonResponse
    {
        $this->passwordResetService->sendLink($request->validated('email'));

        return response()->json([
            'message' => 'لو البريد مسجل عندنا، هيوصلك رابط إعادة التعيين خلال دقائق. الرابط صالح لمدة ساعة.',
        ]);
    }

    public function reset(ResetPasswordRequest $request): JsonResponse
    {
        $this->passwordResetService->reset($request->validated() + [
            'password_confirmation' => $request->input('password_confirmation'),
        ]);

        return response()->json(['message' => 'تم تغيير كلمة المرور بنجاح، سجّل دخولك الآن.']);
    }
}
