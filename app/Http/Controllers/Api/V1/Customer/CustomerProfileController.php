<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\ChangePasswordRequest;
use App\Http\Requests\Customer\UpdateCustomerProfileRequest;
use App\Http\Requests\Customer\UpdatePreferencesRequest;
use App\Http\Resources\CustomerResource;
use App\Services\Customer\CustomerProfileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerProfileController extends Controller
{
    public function __construct(private readonly CustomerProfileService $profile)
    {
    }

    /** لوحة تحكم العميل — إحصائيات + آخر الطلبات */
    public function dashboard(Request $request): JsonResponse
    {
        return response()->json([
            'data' => $this->profile->dashboard($request->user('customer')),
        ]);
    }

    /** تحديث بيانات الملف الشخصي */
    public function update(UpdateCustomerProfileRequest $request): JsonResponse
    {
        $customer = $this->profile->updateProfile(
            $request->user('customer'),
            $request->validated()
        );

        return response()->json([
            'message' => __('messages.profile_updated'),
            'data'    => new CustomerResource($customer),
        ]);
    }

    /** تحديث الصورة الرمزية (multipart) */
    public function updateAvatar(Request $request): JsonResponse
    {
        $request->validate([
            'avatar' => ['required', 'image', 'max:2048'], // 2MB
        ]);

        $file = $request->file('avatar');
        $ext  = $file->getClientOriginalExtension() ?: 'jpg';
        $content = file_get_contents($file->getRealPath());

        $customer = $this->profile->updateAvatar(
            $request->user('customer'),
            $content,
            $ext
        );

        return response()->json([
            'message' => __('messages.avatar_updated'),
            'data'    => new CustomerResource($customer),
        ]);
    }

    /** تغيير كلمة المرور */
    public function changePassword(ChangePasswordRequest $request): JsonResponse
    {
        $customer = $this->profile->changePassword(
            $request->user('customer'),
            $request->input('current_password'),
            $request->input('password')
        );

        return response()->json([
            'message' => __('messages.password_changed'),
            'data'    => new CustomerResource($customer),
        ]);
    }

    /** تحديث تفضيلات اللغة + الموافقة التسويقية */
    public function updatePreferences(UpdatePreferencesRequest $request): JsonResponse
    {
        $customer = $this->profile->updatePreferences(
            $request->user('customer'),
            $request->validated()
        );

        return response()->json([
            'message' => __('messages.preferences_updated'),
            'data'    => new CustomerResource($customer),
        ]);
    }
}
