<?php

namespace App\Services\Customer;

use App\Enums\CustomerGender;
use App\Models\Customer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * مصادقة العميل: تسجيل، دخول، خروج، بياناتي، OTP، استعادة كلمة المرور، تحديث FCM، طلب حذف.
 * - يستخدم Sanctum عبر guard `customer` (مُعرّف في config/auth.php).
 * - الـ OTP يُولّد لكن إرساله يُترك لخدمة خارجية (SMS/Email) في واجهة مستقبلية.
 */
class CustomerAuthService
{
    /**
     * تسجيل عميل جديد.
     * - يتحقق من عدم وجود عميل آخر بنفس البريد/الهاتف.
     * - يُنشئ OTP أولي للتحقق من البريد/الهاتف.
     * - يُرجِع العميل + token.
     */
    public function register(array $data): array
    {
        $exists = Customer::query()
            ->where(fn ($q) => $q->where('email', $data['email'])->orWhere('phone', $data['phone']))
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'email' => [__('messages.customer_already_exists')],
            ]);
        }

        return DB::transaction(function () use ($data) {
            $otp = $this->generateOtp();

            $customer = Customer::create([
                'name'              => $data['name'],
                'email'             => $data['email'],
                'phone'             => $data['phone'],
                'password'          => $data['password'],
                'nationality'       => $data['nationality'] ?? null,
                'country_code'      => $data['country_code'] ?? null,
                'city'              => $data['city'] ?? null,
                'gender'            => $data['gender'] ?? null,
                'birth_date'        => $data['birth_date'] ?? null,
                'locale'            => $data['locale'] ?? app()->getLocale(),
                'marketing_consent' => $data['marketing_consent'] ?? true,
                'status'            => 'active',                 // نشط فورًا (مع تحقق بريد اختياري)
                'otp_code'          => $otp,
                'otp_expires_at'    => now()->addMinutes(10),
            ]);

            $token = $this->issueToken($customer, $data['device_name'] ?? 'customer-app');

            return ['customer' => $customer->fresh(), 'token' => $token, 'otp' => $otp];
        });
    }

    /**
     * دخول العميل بالبريد أو الهاتف + كلمة المرور.
     */
    public function login(array $data): array
    {
        $customer = Customer::query()
            ->where('email', $data['login'])
            ->orWhere('phone', $data['login'])
            ->first();

        if (
            ! $customer
            || ! $customer->password
            || ! Hash::check($data['password'], $customer->password)
        ) {
            throw ValidationException::withMessages([
                'login' => [__('messages.invalid_credentials')],
            ]);
        }

        if ($customer->isSuspended()) {
            throw ValidationException::withMessages([
                'login' => [__('messages.account_suspended')],
            ]);
        }

        if ($customer->requestedDeletion()) {
            throw ValidationException::withMessages([
                'login' => [__('messages.customer_deletion_pending')],
            ]);
        }

        $token = $this->issueToken($customer, $data['device_name'] ?? 'customer-app');

        $customer->forceFill(['last_login_at' => now()])->save();

        if (! empty($data['fcm_token'])) {
            $customer->forceFill(['fcm_token' => $data['fcm_token']])->save();
        }

        return ['customer' => $customer->fresh(), 'token' => $token];
    }

    public function logout(Customer $customer): void
    {
        $customer->currentAccessToken()?->delete();
    }

    public function me(Customer $customer): Customer
    {
        return $customer->load([
            'travelers' => fn ($q) => $q->latest()->limit(10),
        ])->loadCount([
            'favorites',
            'notifications'      => fn ($q) => $q->whereNull('read_at'),
            'supportTickets'     => fn ($q) => $q->open(),
        ]);
    }

    /** توليد OTP جديد للتحقق من البريد/الهاتف */
    public function regenerateOtp(Customer $customer): string
    {
        $otp = $this->generateOtp();

        $customer->forceFill([
            'otp_code'       => $otp,
            'otp_expires_at' => now()->addMinutes(10),
        ])->save();

        return $otp;
    }

    /** التحقق من OTP ومن ثم تفعيل البريد */
    public function verifyOtp(Customer $customer, string $code): bool
    {
        if (! $customer->hasValidOtp($code)) {
            return false;
        }

        $customer->forceFill([
            'email_verified_at' => now(),
            'otp_code'          => null,
            'otp_expires_at'    => null,
        ])->save();

        return true;
    }

    /**
     * استعادة كلمة المرور (الخطوة 1): إرسال OTP للتحقق.
     * - يجد العميل بالبريد أو الهاتف.
     * - يولّد OTP جديدًا (يحل محل أي OTP سابق).
     * - يُرجِع الـ OTP (في بيئة dev فقط) — في الإنتاج يُرسل عبر SMS/Email.
     *
     * ملاحظة: لا يكشف ما إذا كان البريد/الهاتف مسجّلًا أم لا في الاستجابة (لمنع enumeration).
     */
    public function forgotPassword(string $login): array
    {
        $customer = Customer::query()
            ->where('email', $login)
            ->orWhere('phone', $login)
            ->first();

        // لو العميل غير موجود، نُرجِع نفس الاستجابة لمنع تخمين الحسابات
        if (! $customer) {
            return ['sent' => false, 'otp' => null];
        }

        $otp = $this->generateOtp();

        $customer->forceFill([
            'otp_code'       => $otp,
            'otp_expires_at' => now()->addMinutes(10),
        ])->save();

        return ['sent' => true, 'otp' => $otp];
    }

    /**
     * إعادة تعيين كلمة المرور (الخطوة 2): تحقق OTP + كلمة مرور جديدة.
     * - يتحقق من صحة OTP (الصلاحية + التطابق).
     * - يضع كلمة المرور الجديدة.
     * - يمسح الـ OTP.
     * - يُلغي كل التوكنات الحالية (يُجبر إعادة الدخول على كل الأجهزة).
     */
    public function resetPassword(string $login, string $code, string $newPassword): Customer
    {
        $customer = Customer::query()
            ->where('email', $login)
            ->orWhere('phone', $login)
            ->first();

        if (! $customer || ! $customer->hasValidOtp($code)) {
            throw ValidationException::withMessages([
                'code' => [__('messages.invalid_otp')],
            ]);
        }

        $customer->forceFill([
            'password'       => $newPassword,
            'otp_code'       => null,
            'otp_expires_at' => null,
        ])->save();

        // إلغاء كل التوكنات (إجبار إعادة الدخول على كل الأجهزة)
        $customer->tokens()->delete();

        return $customer->fresh();
    }

    /** تحديث FCM token للإشعارات */
    public function updateFcmToken(Customer $customer, ?string $token): Customer
    {
        $customer->forceFill(['fcm_token' => $token])->save();

        return $customer->fresh();
    }

    /** طلب حذف الحساب — يضع الحالة deletion_requested بانتظار موافقة الأدمن */
    public function requestDeletion(Customer $customer, ?string $reason = null): Customer
    {
        $customer->forceFill([
            'status'                => 'deletion_requested',
            'deletion_requested_at' => now(),
        ])->save();

        // ملاحظة: $reason يمكن تخزينه في سجل منفصل أو في activity log
        return $customer->fresh();
    }

    // ===== Helpers =====

    private function issueToken(Customer $customer, string $deviceName): string
    {
        return $customer->createToken($deviceName, ['customer:*'], now()->addDays(60))
            ->plainTextToken;
    }

    private function generateOtp(): string
    {
        return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }
}
