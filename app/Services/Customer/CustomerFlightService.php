<?php

namespace App\Services\Customer;

use App\Enums\FlightBookingStatus;
use App\Models\Customer;
use App\Models\FlightBooking;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * خدمة حجوزات الطيران للعميل.
 *
 * ملاحظة مهمة: على عكس الـ tours/hotels، الـ flight_bookings حاليًا تُنشأ يدويًا
 * من الشركة (Partner) وليس من كتالوج منشور. لذا هذه الخدمة تركّز على:
 *   - استعراض حجوزات الطيران الخاصة بالعميل.
 *   - تفاصيل حجز.
 *   - إلغاء حجز (لو Pending).
 *
 * لو احتجت بحث/حجز رحلات طيران مباشر (مع شريك طيران)، يمكن إضافة:
 *   - جدول flights (كتالوج رحلات الطيران المنشورة)
 *   - browse endpoints
 * لكن حاليًا الـ flight_bookings تُنشأ عبر الشركة الموظفة للعميل.
 */
class CustomerFlightService
{
    /** قائمة حجوزات الطيران الخاصة بالعميل (عبر client_email) */
    public function myBookings(Customer $customer, array $filters): LengthAwarePaginator
    {
        return $customer->flightBookings()
            ->with(['partner:id,name,name_ar,name_en,city,city_ar,city_en'])
            ->when($filters['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->when($filters['q'] ?? null, function ($q, $s) {
                $q->where(function ($sub) use ($s) {
                    $sub->where('pnr', 'like', "%{$s}%")
                        ->orWhere('origin', 'like', "%{$s}%")
                        ->orWhere('destination', 'like', "%{$s}%")
                        ->orWhere('airline', 'like', "%{$s}%");
                });
            })
            ->latest()
            ->paginate($filters['per_page'] ?? 15)
            ->through(fn (FlightBooking $b) => $this->formatBooking($b));
    }

    /** تفاصيل حجز طيران */
    public function showBooking(Customer $customer, int $id): FlightBooking
    {
        $booking = $customer->flightBookings()
            ->with(['partner:id,name,name_ar,name_en,city,city_ar,city_en'])
            ->find($id);

        if (! $booking) {
            throw new ModelNotFoundException(__('messages.booking_not_found'));
        }

        return $booking;
    }

    /**
     * إلغاء حجز طيران (لو Pending فقط).
     * - لا يمكن إلغاء الحجوزات المؤكدة/المكتملة/المستردة من جانب العميل
     *   (تتطلب تواصل مع الشركة).
     */
    public function cancelBooking(Customer $customer, int $id, ?string $reason = null): FlightBooking
    {
        $booking = $this->showBooking($customer, $id);

        if ($booking->status !== FlightBookingStatus::Pending) {
            throw ValidationException::withMessages([
                'booking' => [__('messages.flight_cancel_not_allowed')],
            ]);
        }

        $booking->update([
            'status' => FlightBookingStatus::Cancelled->value,
        ]);

        return $booking->fresh(['partner:id,name,name_ar,name_en']);
    }

    // ===== Helpers =====

    public function formatBooking(FlightBooking $b): array
    {
        return [
            'id'              => $b->id,
            'pnr'             => $b->pnr,
            'partner'         => $b->partner ? [
                'id'   => $b->partner->id,
                'name' => $b->partner->name,
                'city' => $b->partner->city,
            ] : null,
            'client_name'     => $b->client_name,
            'origin'          => $b->origin,
            'destination'     => $b->destination,
            'airline'         => $b->airline,
            'flight_date'     => $b->flight_date?->toIso8601String(),
            'passengers'      => is_string($b->passengers) ? json_decode($b->passengers, true) : $b->passengers,
            'amount'          => (float) $b->amount,
            'status'          => $b->status->value,
            'status_label'    => $b->status->label(),
            'service_label'   => $b->serviceLabel(),
            'created_at'      => $b->created_at?->toIso8601String(),
        ];
    }
}
