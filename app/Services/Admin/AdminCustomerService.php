<?php

namespace App\Services\Admin;

use App\Models\Booking;
use App\Models\Customer;
use App\Models\EsimOrder;
use App\Models\FlightBooking;
use App\Models\HotelBooking;
use App\Models\VisaRequest;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class AdminCustomerService
{
    /** الكروت الأربعة + المقارنة بالشهر الماضي */
    public function stats(): array
    {
        $now = now();
        $from = $now->copy()->startOfMonth();
        $prevFrom = $now->copy()->subMonthNoOverflow()->startOfMonth();
        $prevTo = $now->copy()->subMonthNoOverflow()->endOfMonth();

        $total = Customer::count();
        $totalPrev = Customer::whereBetween('created_at', [$prevFrom, $prevTo])->count();

        $active = Customer::where('status', 'active')
            ->where('last_activity_at', '>=', $from)
            ->count();
        $activePrev = Customer::where('status', 'active')
            ->whereBetween('last_activity_at', [$prevFrom, $prevTo])
            ->count();

        $avgBasket = (float) Customer::where('bookings_count', '>', 0)->avg('total_spent');
        $avgBasketPrev = (float) Customer::where('bookings_count', '>', 0)
            ->where('last_activity_at', '<', $from)
            ->avg('total_spent');

        $deletionRequests = Customer::where('status', 'deletion_requested')->count();
        $deletionPrev = Customer::where('status', 'deletion_requested')
            ->whereBetween('deletion_requested_at', [$prevFrom, $prevTo])
            ->count();

        return [
            'total' => ['value' => $total, 'change' => $this->delta($total, $totalPrev)],
            'active_this_month' => ['value' => $active, 'change' => $this->delta($active, $activePrev)],
            'avg_basket' => ['value' => round($avgBasket, 2), 'change' => $this->delta($avgBasket, $avgBasketPrev)],
            'deletion_requests' => ['value' => $deletionRequests, 'change' => $this->delta($deletionRequests, $deletionPrev)],
        ];
    }

    /** قائمة العملاء مع الفلاتر: q / status / nationality / per_page */
    public function list(array $filters): LengthAwarePaginator
    {
        return Customer::query()
            ->when($filters['q'] ?? null, function ($q, $s) {
                $q->where(function ($sub) use ($s) {
                    $sub->where('name', 'like', "%{$s}%")
                        ->orWhere('email', 'like', "%{$s}%")
                        ->orWhere('phone', 'like', "%{$s}%")
                        ->orWhere('passport_number', 'like', "%{$s}%");
                });
            })
            ->when($filters['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->when($filters['nationality'] ?? null, fn ($q, $n) => $q->where('nationality', $n))
            ->latest('last_activity_at')
            ->paginate($filters['per_page'] ?? 15)
            ->through(fn (Customer $c) => [
                'id' => $c->id,
                'name' => $c->name,
                'email' => $c->email,
                'phone' => $c->phone,
                'passport_number' => $c->passport_number,
                'nationality' => $c->nationality,
                'bookings_count' => $c->bookings_count,
                'total_spent' => (float) $c->total_spent,
                'last_activity_at' => $c->last_activity_at?->toIso8601String(),
                'status' => $c->status,
                'status_label' => $this->statusLabel($c->status),
            ]);
    }

    /** تفاصيل العميل: الإحصائيات + الملف + آخر الطلبات */
    public function detail(Customer $customer): array
    {
        $customer->load([]);

        $orders = collect()
            ->merge($this->rows($customer->flightBookings()->latest()->take(10)->get(), 'flight', fn ($b) => [
                'reference' => $b->pnr,
                'service_label' => $b->serviceLabel(),
                'amount' => (float) $b->amount,
                'status' => $b->status->value,
                'created_at' => $b->created_at?->toIso8601String(),
            ]))
            ->merge($this->rows($customer->hotelBookings()->latest()->take(10)->get(), 'hotel', fn ($b) => [
                'reference' => $b->reference,
                'service_label' => "فندق · {$b->roomType?->name}",
                'amount' => (float) $b->total_amount,
                'status' => $b->status->value,
                'created_at' => $b->created_at?->toIso8601String(),
            ]))
            ->merge($this->rows($customer->bookings()->latest()->take(10)->get(), 'trip', fn ($b) => [
                'reference' => $b->reference,
                'service_label' => "رحلة · {$b->trip?->destination}",
                'amount' => (float) $b->total_amount,
                'status' => $b->status->value,
                'created_at' => $b->created_at?->toIso8601String(),
            ]))
            ->merge($this->rows($customer->visaRequests()->latest()->take(10)->get(), 'visa', fn ($b) => [
                'reference' => $b->reference,
                'service_label' => "تأشيرة · {$b->type?->name}",
                'amount' => (float) $b->amount,
                'status' => $b->status->value,
                'created_at' => $b->created_at?->toIso8601String(),
            ]))
            ->sortByDesc('created_at')
            ->take(15)
            ->values();

        return [
            'profile' => [
                'id' => $customer->id,
                'name' => $customer->name,
                'email' => $customer->email,
                'phone' => $customer->phone,
                'passport_number' => $customer->passport_number,
                'nationality' => $customer->nationality,
                'status' => $customer->status,
                'status_label' => $this->statusLabel($customer->status),
                'created_at' => $customer->created_at?->toIso8601String(),
                'last_activity_at' => $customer->last_activity_at?->toIso8601String(),
            ],
            'stats' => [
                'total_spent' => ['value' => (float) $customer->total_spent, 'change' => null],
                'orders' => ['value' => $customer->bookings_count, 'change' => null],
                'visas' => ['value' => $customer->visaRequests()->count(), 'change' => null],
            ],
            'orders' => $orders,
        ];
    }

    public function suspend(Customer $c): Customer
    {
        $c->update(['status' => 'suspended']);

        return $c->fresh();
    }

    public function activate(Customer $c): Customer
    {
        $c->update(['status' => 'active', 'deletion_requested_at' => null]);

        return $c->fresh();
    }

    /** الموافقة على طلب حذف الحساب — يحذف فعليًا */
    public function approveDeletion(Customer $c): void
    {
        $c->delete();
    }

    /** رفض طلب الحذف وإعادة التفعيل */
    public function rejectDeletion(Customer $c): Customer
    {
        $c->update(['status' => 'active', 'deletion_requested_at' => null]);

        return $c->fresh();
    }

    public function exportCsv(array $filters): Collection
    {
        return Customer::query()
            ->when($filters['q'] ?? null, function ($q, $s) {
                $q->where(function ($sub) use ($s) {
                    $sub->where('name', 'like', "%{$s}%")
                        ->orWhere('email', 'like', "%{$s}%")
                        ->orWhere('phone', 'like', "%{$s}%")
                        ->orWhere('passport_number', 'like', "%{$s}%");
                });
            })
            ->when($filters['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->latest('last_activity_at')
            ->get()
            ->map(fn (Customer $c) => [
                'الاسم' => $c->name,
                'البريد' => $c->email,
                'الهاتف' => $c->phone,
                'جواز السفر' => $c->passport_number,
                'الجنسية' => $c->nationality,
                'عدد الحجوزات' => $c->bookings_count,
                'إجمالي الإنفاق' => (float) $c->total_spent,
                'الحالة' => $this->statusLabel($c->status),
                'آخر نشاط' => $c->last_activity_at?->toDateTimeString(),
            ]);
    }

    private function rows($collection, string $service, callable $map): Collection
    {
        return $collection->map(fn ($b) => array_merge(['service' => $service], $map($b)));
    }

    private function statusLabel(string $status): string
    {
        return match ($status) {
            'active' => 'نشط',
            'suspended' => 'موقوف',
            'deletion_requested' => 'طلب حذف',
            default => $status,
        };
    }

    private function delta(float $now, float $prev): ?float
    {
        return $prev > 0 ? round(($now - $prev) / $prev * 100, 1) : null;
    }
}
