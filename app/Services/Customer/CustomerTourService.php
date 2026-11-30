<?php

namespace App\Services\Customer;

use App\Enums\BookingStatus;
use App\Enums\TripStatus;
use App\Models\Booking;
use App\Models\Customer;
use App\Models\Trip;
use App\Models\TripDeparture;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * خدمة الرحلات السياحية للعميل:
 *   - تصفح الرحلات المنشورة (بحث/فلترة/ترتيب)
 *   - تفاصيل رحلة + مواعيد + برنامج الرحلة
 *   - إنشاء حجز على موعد معيّن
 *   - قائمة حجوزات العميل
 *   - تفاصيل حجز
 *   - إلغاء حجز (لو Pending)
 *
 * علاقة الحجز بالعميل: عبر `client_email` (نفس نمط Customer.php الموجود).
 */
class CustomerTourService
{
    // ===== 1) تصفّح الرحلات =====

    /**
     * قائمة الرحلات المنشورة فقط + فلترة.
     *
     * فلاتر مدعومة:
     *   - q           : بحث في destination / name / description
     *   - destination : فلترة دقيقة
     *   - type        : trip_type enum
     *   - min_price   : أقل سعر للبالغ
     *   - max_price   : أعلى سعر للبالغ
     *   - sort        : latest | price_asc | price_desc | popular
     *   - per_page    : 5..50
     */
    public function list(array $filters): LengthAwarePaginator
    {
        return Trip::query()
            ->published()
            ->with([
                'images' => fn ($q) => $q->orderBy('sort_order')->limit(1),
                'partner:id,name',
            ])
            ->when($filters['q'] ?? null, function ($q, $s) {
                $q->where(function ($sub) use ($s) {
                    $sub->where('name', 'like', "%{$s}%")
                        ->orWhere('destination', 'like', "%{$s}%")
                        ->orWhere('description', 'like', "%{$s}%");
                });
            })
            ->when($filters['destination'] ?? null, fn ($q, $d) => $q->where('destination', $d))
            ->when($filters['type'] ?? null, fn ($q, $t) => $q->where('type', $t))
            ->when($filters['min_price'] ?? null, fn ($q, $p) => $q->where('adult_price', '>=', $p))
            ->when($filters['max_price'] ?? null, fn ($q, $p) => $q->where('adult_price', '<=', $p))
            ->when(($filters['sort'] ?? 'latest') === 'latest', fn ($q) => $q->latest('published_at'))
            ->when(($filters['sort'] ?? null) === 'price_asc', fn ($q) => $q->orderBy('adult_price'))
            ->when(($filters['sort'] ?? null) === 'price_desc', fn ($q) => $q->orderByDesc('adult_price'))
            ->when(($filters['sort'] ?? null) === 'popular', fn ($q) => $q->withCount('bookings')->orderByDesc('bookings_count'))
            ->paginate($filters['per_page'] ?? 12)
            ->through(fn (Trip $t) => $this->formatListItem($t));
    }

    /** تفاصيل رحلة + مواعيد قادمة + برنامج + صور */
    public function show(int $id): array
    {
        $trip = Trip::query()
            ->published()
            ->with([
                'images'         => fn ($q) => $q->orderBy('sort_order'),
                'partner:id,name,city',
                'itineraries'    => fn ($q) => $q->orderBy('day')->orderBy('sort_order'),
                'departures'     => fn ($q) => $q->where('date', '>=', today())
                    ->where('status', 'active')
                    ->orderBy('date')
                    ->take(20),
            ])
            ->find($id);

        if (! $trip) {
            throw new ModelNotFoundException(__('messages.tour_not_found'));
        }

        return $this->formatDetail($trip);
    }

    /** قائمة وجهات متاحة (للفلتر في الـ frontend) */
    public function destinations(): array
    {
        return Trip::query()
            ->published()
            ->whereNotNull('destination')
            ->select('destination')
            ->selectRaw('COUNT(*) as trips_count, MIN(adult_price) as price_from')
            ->groupBy('destination')
            ->orderByDesc('trips_count')
            ->get()
            ->map(fn ($r) => [
                'name'        => $r->destination,
                'trips_count' => (int) $r->trips_count,
                'price_from'  => (float) $r->price_from,
            ])
            ->all();
    }

    // ===== 2) الحجز =====

    /**
     * إنشاء حجز رحلة.
     * - يتحقق من وجود الرحلة + المواعيد.
     * - يتحقق من توفر المقاعد في الموعد.
     * - يحسب الإجمالي: adults * adult_price + children * child_price.
     * - يخصم عمولة الشريك (commission_amount = total * commission_rate / 100).
     * - يربط الحجز بالعميل عبر `client_email`.
     *
     * @param Customer $customer العميل المسجّل
     * @param array $data { trip_id, departure_id, adults, children, traveler_id?, notes? }
     */
    public function createBooking(Customer $customer, array $data): Booking
    {
        return DB::transaction(function () use ($customer, $data) {
            $trip = Trip::query()->published()->find($data['trip_id']);
            if (! $trip) {
                throw ValidationException::withMessages([
                    'trip_id' => [__('messages.tour_not_found')],
                ]);
            }

            $departure = $trip->departures()
                ->where('id', $data['departure_id'])
                ->where('date', '>=', today())
                ->first();
            if (! $departure) {
                throw ValidationException::withMessages([
                    'departure_id' => [__('messages.departure_not_available')],
                ]);
            }

            $adults   = (int) ($data['adults'] ?? 1);
            $children = (int) ($data['children'] ?? 0);
            $seatsNeeded = $adults + $children;

            if ($departure->seatsAvailable() < $seatsNeeded) {
                throw ValidationException::withMessages([
                    'departure_id' => [__('messages.no_seats_available')],
                ]);
            }

            $total = round(
                ($adults * (float) $trip->adult_price) + ($children * (float) $trip->child_price),
                2
            );
            $commission = round($total * (float) $trip->commission_rate / 100, 2);

            // لو فيه traveler_id، نستخدم بياناته؛ غير ذلك نستخدم بيانات العميل
            $travelerName = $customer->name;
            $travelerPhone = $customer->phone;
            if (! empty($data['traveler_id'])) {
                $traveler = $customer->travelers()->find($data['traveler_id']);
                if ($traveler) {
                    $travelerName = $traveler->full_name;
                    $travelerPhone = $traveler->phone ?: $customer->phone;
                }
            }

            $booking = Booking::create([
                'reference'          => Booking::generateReference(),
                'partner_id'         => $trip->partner_id,
                'trip_id'            => $trip->id,
                'departure_id'       => $departure->id,
                'client_name'        => $travelerName,
                'client_phone'       => $travelerPhone,
                'client_email'       => $customer->email,
                'adults'             => $adults,
                'children'           => $children,
                'total_amount'       => $total,
                'commission_amount'  => $commission,
                'status'             => BookingStatus::Pending->value,
                'notes'              => $data['notes'] ?? null,
            ]);

            // زيادة seats_booked للموعد
            $departure->increment('seats_booked', $seatsNeeded);

            return $booking->fresh(['trip:id,name,destination,adult_price,child_price', 'departure:id,date,time,location']);
        });
    }

    /** قائمة حجوزات العميل (مع فلترة status) */
    public function myBookings(Customer $customer, array $filters): LengthAwarePaginator
    {
        return $customer->bookings()
            ->with([
                'trip:id,name,destination,adult_price,child_price,type',
                'trip.images' => fn ($q) => $q->orderBy('sort_order')->limit(1),
                'departure:id,date,time,location',
                'partner:id,name,city',
            ])
            ->when($filters['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->latest()
            ->paginate($filters['per_page'] ?? 15)
            ->through(fn (Booking $b) => $this->formatBooking($b));
    }

    /** تفاصيل حجز */
    public function showBooking(Customer $customer, int $id): Booking
    {
        $booking = $customer->bookings()
            ->with([
                'trip:id,name,destination,adult_price,child_price,type,duration,description,inclusions',
                'trip.images',
                'trip.itineraries' => fn ($q) => $q->orderBy('day'),
                'departure:id,date,time,location,seats_total,seats_booked',
                'partner:id,name,city,phone',
            ])
            ->find($id);

        if (! $booking) {
            throw new ModelNotFoundException(__('messages.booking_not_found'));
        }

        return $booking;
    }

    /** إلغاء حجز (لو Pending فقط) + تحرير المقاعد */
    public function cancelBooking(Customer $customer, int $id, ?string $reason = null): Booking
    {
        $booking = $this->showBooking($customer, $id);

        if ($booking->status !== BookingStatus::Pending) {
            throw ValidationException::withMessages([
                'booking' => [__('messages.booking_cancel_not_allowed')],
            ]);
        }

        return DB::transaction(function () use ($booking, $reason) {
            $booking->update([
                'status' => BookingStatus::Cancelled->value,
                'notes'  => $reason ? $booking->notes . "\n[إلغاء العميل]: " . $reason : $booking->notes,
            ]);

            // تحرير المقاعد في الموعد
            $seats = $booking->adults + $booking->children;
            if ($booking->departure) {
                $booking->departure->decrement('seats_booked', $seats);
            }

            return $booking->fresh(['trip:id,name,destination', 'departure:id,date']);
        });
    }

    // ===== Helpers: Formatting =====

    public function formatListItem(Trip $t): array
    {
        $coverImage = $t->relationLoaded('images') ? $t->images->firstWhere('is_cover', true) ?? $t->images->first() : null;

        return [
            'id'              => $t->id,
            'name'            => $t->name,
            'destination'     => $t->destination,
            'type'            => $t->type?->value,
            'duration'        => $t->duration,
            'adult_price'     => (float) $t->adult_price,
            'child_price'     => (float) $t->child_price,
            'max_group_size'  => (int) $t->max_group_size,
            'cover_image'     => $coverImage?->path ? Storage::disk('public')->url($coverImage->path) : null,
            'partner_name'    => $t->partner?->name,
            'next_departure'  => $t->relationLoaded('departures')
                ? $t->departures->firstWhere('date', '>=', today())?->date?->toIso8601String()
                : null,
            'published_at'    => $t->published_at?->toIso8601String(),
        ];
    }

    public function formatDetail(Trip $t): array
    {
        return [
            'id'              => $t->id,
            'name'            => $t->name,
            'destination'     => $t->destination,
            'type'            => $t->type?->value,
            'duration'        => $t->duration,
            'description'     => $t->description,
            'adult_price'     => (float) $t->adult_price,
            'child_price'     => (float) $t->child_price,
            'max_group_size'  => (int) $t->max_group_size,
            'commission_rate' => (float) $t->commission_rate,
            'inclusions'      => $t->inclusions ?? [],
            'images'          => $t->relationLoaded('images')
                ? $t->images->map(fn ($i) => [
                    'id'        => $i->id,
                    'url'       => Storage::disk('public')->url($i->path),
                    'is_cover'  => (bool) $i->is_cover,
                ])->values()->all()
                : [],
            'partner'         => $t->partner ? [
                'id'   => $t->partner->id,
                'name' => $t->partner->name,
                'city' => $t->partner->city,
            ] : null,
            'itineraries'     => $t->relationLoaded('itineraries')
                ? $t->itineraries->map(fn ($it) => [
                    'day'        => (int) $it->day,
                    'title'      => $it->title,
                    'description'=> $it->description,
                    'sort_order' => (int) $it->sort_order,
                ])->values()->all()
                : [],
            'upcoming_departures' => $t->relationLoaded('departures')
                ? $t->departures->map(fn (TripDeparture $d) => [
                    'id'              => $d->id,
                    'date'            => $d->date?->toIso8601String(),
                    'time'            => $d->time,
                    'location'        => $d->location,
                    'seats_total'     => (int) $d->seats_total,
                    'seats_booked'    => (int) $d->seats_booked,
                    'seats_available' => $d->seatsAvailable(),
                ])->values()->all()
                : [],
            'published_at'    => $t->published_at?->toIso8601String(),
        ];
    }

    public function formatBooking(Booking $b): array
    {
        return [
            'id'                => $b->id,
            'reference'         => $b->reference,
            'trip'              => $b->trip ? [
                'id'          => $b->trip->id,
                'name'        => $b->trip->name,
                'destination' => $b->trip->destination,
                'cover_image' => $b->trip->relationLoaded('images') && $b->trip->images->isNotEmpty()
                    ? Storage::disk('public')->url($b->trip->images->first()->path)
                    : null,
            ] : null,
            'departure'         => $b->departure ? [
                'id'       => $b->departure->id,
                'date'     => $b->departure->date?->toIso8601String(),
                'time'     => $b->departure->time,
                'location' => $b->departure->location,
            ] : null,
            'partner'           => $b->partner ? [
                'id'   => $b->partner->id,
                'name' => $b->partner->name,
                'city' => $b->partner->city,
            ] : null,
            'adults'            => (int) $b->adults,
            'children'          => (int) $b->children,
            'total_amount'      => (float) $b->total_amount,
            'status'            => $b->status->value,
            'status_label'      => $b->status->label(),
            'notes'             => $b->notes,
            'created_at'        => $b->created_at?->toIso8601String(),
        ];
    }
}
