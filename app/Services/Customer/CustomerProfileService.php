<?php

namespace App\Services\Customer;

use App\Models\Customer;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * إدارة ملف العميل الشخصي:
 *  - تحديث البيانات (الاسم، الهاتف، الجنسية، الصورة، ...).
 *  - تغيير كلمة المرور.
 *  - تفضيلات اللغة والإشعارات.
 *  - تحميل الصورة الرمزية.
 */
class CustomerProfileService
{
    /**
     * تحديث بيانات العميل.
     * - البريد لا يُغيَّر من هنا (له مسار تحقق منفصل).
     * - كلمة المرور لا تُغيَّر من هنا.
     */
    public function updateProfile(Customer $customer, array $data): Customer
    {
      $allowed = array_intersect_key($data, array_flip([
    'name',
    'phone',
    'nationality',
    'country_code',
    'city',
    'gender',
    'birth_date',
    'locale',
    'marketing_consent',
    'passport_number',
    'passport_expiry_date',
]));

        if (isset($data['phone']) && $data['phone'] !== $customer->phone) {
            $taken = Customer::query()
                ->whereKeyNot($customer->id)
                ->where('phone', $data['phone'])
                ->exists();

            if ($taken) {
                throw ValidationException::withMessages([
                    'phone' => [__('messages.phone_taken')],
                ]);
            }
        }

        $customer->fill($allowed);
        $customer->save();

        return $customer->fresh();
    }

    /** تحميل/تحديث الصورة الرمزية — تُخزَّن في disk `public` */
    public function updateAvatar(Customer $customer, string $fileContent, string $extension = 'jpg'): Customer
    {
        $path = "customers/avatars/{$customer->id}-" . Str::random(8) . ".{$extension}";
        Storage::disk('public')->put($path, $fileContent);

        if ($customer->avatar && Storage::disk('public')->exists($customer->avatar)) {
            Storage::disk('public')->delete($customer->avatar);
        }

        $customer->forceFill(['avatar' => $path])->save();

        return $customer->fresh();
    }

    /** تغيير كلمة المرور — يجب التحقق من القديمة أولًا */
    public function changePassword(Customer $customer, string $currentPassword, string $newPassword): Customer
    {
        if (! password_verify($currentPassword, $customer->password)) {
            throw ValidationException::withMessages([
                'current_password' => [__('messages.current_password_wrong')],
            ]);
        }

        $customer->forceFill(['password' => $newPassword])->save();

        // إلغاء كل التوكنات الأخرى (إجبار إعادة الدخول على الأجهزة الأخرى)
        $customer->tokens()->whereKeyNot($customer->currentAccessToken()?->id ?? 0)->delete();

        return $customer->fresh();
    }

    /** تحديث تفضيلات العميل (اللغة + الموافقة التسويقية) */
    public function updatePreferences(Customer $customer, array $data): Customer
    {
        $customer->forceFill([
            'locale'            => $data['locale'] ?? $customer->locale,
            'marketing_consent' => $data['marketing_consent'] ?? $customer->marketing_consent,
        ])->save();

        return $customer->fresh();
    }

    /** لوحة تحكم العميل — إحصائيات سريعة + آخر الطلبات */
    public function dashboard(Customer $customer): array
    {
        $customer->loadMissing([]);

        $orders = collect()
            ->merge($this->orderRows($customer->bookings()->latest()->take(5)->get(), 'trip', fn ($b) => [
                'reference'       => $b->reference,
                'label'           => $b->trip?->destination ?? '—',
                'amount'          => (float) $b->total_amount,
                'status'          => $b->status->value,
                'created_at'      => $b->created_at?->toIso8601String(),
            ]))
            ->merge($this->orderRows($customer->hotelBookings()->latest()->take(5)->get(), 'hotel', fn ($b) => [
                'reference'       => $b->reference,
                'label'           => $b->roomType?->name ?? '—',
                'amount'          => (float) $b->total_amount,
                'status'          => $b->status->value,
                'created_at'      => $b->created_at?->toIso8601String(),
            ]))
            ->merge($this->orderRows($customer->flightBookings()->latest()->take(5)->get(), 'flight', fn ($b) => [
                'reference'       => $b->pnr,
                'label'           => $b->serviceLabel(),
                'amount'          => (float) $b->amount,
                'status'          => $b->status->value,
                'created_at'      => $b->created_at?->toIso8601String(),
            ]))
            ->merge($this->orderRows($customer->visaRequests()->latest()->take(5)->get(), 'visa', fn ($b) => [
                'reference'       => $b->reference,
                'label'           => $b->type?->name ?? '—',
                'amount'          => (float) $b->amount,
                'status'          => $b->status->value,
                'created_at'      => $b->created_at?->toIso8601String(),
            ]))
            ->merge($this->orderRows($customer->esimOrders()->latest()->take(5)->get(), 'esim', fn ($b) => [
                'reference'       => $b->reference ?? '—',
                'label'           => $b->package?->name ?? '—',
                'amount'          => (float) $b->amount,
                'status'          => $b->status->value,
                'created_at'      => $b->created_at?->toIso8601String(),
            ]))
            ->sortByDesc('created_at')
            ->take(8)
            ->values();

        return [
            'profile' => [
                'id'               => $customer->id,
                'name'             => $customer->name,
                'avatar'           => $customer->avatar,
                'email'            => $customer->email,
                'email_verified'   => $customer->isEmailVerified(),
                'phone'            => $customer->phone,
                'nationality'      => $customer->nationality,
                'city'             => $customer->city,
            ],
            'stats' => [
                'orders'              => $customer->bookings_count,
                'total_spent'         => (float) $customer->total_spent,
                'favorites'           => $customer->favorites()->count(),
                'unread_notifications' => $customer->notifications()->whereNull('read_at')->count(),
                'open_tickets'        => $customer->supportTickets()->open()->count(),
                'travelers'           => $customer->travelers()->count(),
            ],
            'recent_orders' => $orders,
        ];
    }

    private function orderRows($collection, string $service, callable $map): \Illuminate\Support\Collection
    {
        return $collection->map(fn ($b) => array_merge(['service' => $service], $map($b)));
    }
}
