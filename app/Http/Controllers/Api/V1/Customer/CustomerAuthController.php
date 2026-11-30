<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\ForgotPasswordRequest;
use App\Http\Requests\Customer\LoginCustomerRequest;
use App\Http\Requests\Customer\RegisterCustomerRequest;
use App\Http\Requests\Customer\ResetPasswordRequest;
use App\Http\Resources\CustomerResource;
use App\Services\Customer\CustomerAuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CustomerAuthController extends Controller
{
    public function __construct(private readonly CustomerAuthService $auth)
    {
    }

    /** تسجيل عميل جديد */
    public function register(RegisterCustomerRequest $request): JsonResponse
    {
        $result = $this->auth->register($request->validated());

        return response()->json([
            'message' => __('messages.customer_registered'),
            'data'    => [
                'customer'  => new CustomerResource($result['customer']),
                'token'     => $result['token'],
                'token_type' => 'Bearer',
                'otp_sent'  => true,
                'otp_expires_in_minutes' => 10,
            ],
        ], 201);
    }

    /** دخول العميل */
    public function login(LoginCustomerRequest $request): JsonResponse
    {
        $result = $this->auth->login($request->validated());

        return response()->json([
            'message' => __('messages.login_success'),
            'data'    => [
                'customer'  => new CustomerResource($result['customer']),
                'token'     => $result['token'],
                'token_type' => 'Bearer',
            ],
        ]);
    }

    /** خروج العميل */
    public function logout(Request $request): JsonResponse
    {
        $this->auth->logout($request->user('customer'));

        return response()->json(['message' => __('messages.logout_success')]);
    }

    /** بياناتي */
    public function me(Request $request): JsonResponse
    {
        $customer = $this->auth->me($request->user('customer'));

        return response()->json([
            'data' => new CustomerResource($customer),
        ]);
    }

    /** طلب OTP جديد للتحقق من البريد/الهاتف */
    public function requestOtp(Request $request): JsonResponse
    {
        $customer = $request->user('customer');
        $otp = $this->auth->regenerateOtp($customer);

        // ملاحظة: في الإنتاج لا يُرجع الـ OTP في الاستجابة، يُرسل عبر SMS/Email.
        return response()->json([
            'message' => __('messages.otp_sent'),
            'data'    => [
                'otp'                       => app()->environment('local') ? $otp : null,
                'expires_in_minutes'        => 10,
            ],
        ]);
    }

    /** التحقق من OTP */
    public function verifyOtp(Request $request): JsonResponse
    {
        $request->validate([
            'code' => ['required', 'string', 'size:6'],
        ]);

        $ok = $this->auth->verifyOtp($request->user('customer'), $request->input('code'));

        if (! $ok) {
            throw ValidationException::withMessages([
                'code' => [__('messages.invalid_otp')],
            ]);
        }

        return response()->json([
            'message' => __('messages.email_verified'),
        ]);
    }

    /**
     * استعادة كلمة المرور (الخطوة 1): طلب OTP.
     * - endpoint عام (لا يتطلب token).
     * - لا يكشف ما إذا كان البريد/الهاتف مسجّلًا (لمنع enumeration).
     */
    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        $result = $this->auth->forgotPassword($request->input('login'));

        return response()->json([
            'message' => __('messages.password_reset_otp_sent'),
            'data'    => [
                // في الإنتاج: لا يُرجع الـ OTP. هنا فقط في بيئة dev.
                'otp'                => app()->environment('local') ? $result['otp'] : null,
                'expires_in_minutes' => 10,
            ],
        ]);
    }

    /**
     * إعادة تعيين كلمة المرور (الخطوة 2): تحقق OTP + كلمة مرور جديدة.
     * - endpoint عام (لا يتطلب token).
     * - يُلغي كل التوكنات الحالية بعد النجاح.
     */
    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        $customer = $this->auth->resetPassword(
            $request->input('login'),
            $request->input('code'),
            $request->input('password')
        );

        return response()->json([
            'message' => __('messages.password_reset_success'),
            'data'    => [
                'customer_id' => $customer->id,
                'email'       => $customer->email,
            ],
        ]);
    }

    /** تحديث FCM token للإشعارات */
    public function updateFcmToken(Request $request): JsonResponse
    {
        $request->validate([
            'fcm_token' => ['nullable', 'string', 'max:255'],
        ]);

        $customer = $this->auth->updateFcmToken(
            $request->user('customer'),
            $request->input('fcm_token')
        );

        return response()->json([
            'message' => __('messages.fcm_updated'),
            'data'    => new CustomerResource($customer),
        ]);
    }

    /** طلب حذف الحساب */
    public function requestDeletion(Request $request): JsonResponse
    {
        $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $customer = $this->auth->requestDeletion(
            $request->user('customer'),
            $request->input('reason')
        );

        return response()->json([
            'message' => __('messages.deletion_requested'),
            'data'    => new CustomerResource($customer),
        ]);
    }
}
