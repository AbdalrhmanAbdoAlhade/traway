<?php

namespace App\Services\Customer;

use App\Enums\BookingSource;
use App\Enums\HotelBookingStatus;
use App\Enums\RoomRateStatus;
use App\Models\Customer;
use App\Models\HotelBooking;
use App\Models\HotelProfile;
use App\Models\RoomRate;
use App\Models\RoomType;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * خدمة الفنادق للعميل:
 *   - تصفح الفنادق المنشورة (بحث/فلترة بالنجوم/المدينة/المرافق)
 *   - تفاصيل فندق + أنواع الغرف + صور
 *   - التحقق من توفر نوع غرفة في فترة (check_in → check_out) + حساب السعر
 *   - إنشاء حجز فندق
 *   - قائمة حجوزاتي + تفاصيل + إلغاء
 *
 * علاقة الحجز بالعميل: عبر `guest_email` (نفس نمط Customer.php الموجود).
 */
class CustomerHotelService
{
    // ===== 1) تصفّح الفنادق =====

    public function list(array $filters): LengthAwarePaginator
    {
        return HotelProfile::query()
            ->published()
            ->with([
                'partner:id,name,name_ar,name_en,city,city_ar,city_en',
                'images' => fn ($q) => $q->orderBy('sort_order')->limit(1),
            ])
            ->when($filters['q'] ?? null, function ($q, $s) {
                $q->where(function ($sub) use ($s) {
                    $sub->where('name_ar', 'like', "%{$s}%")
                        ->orWhere('name_en', 'like', "%{$s}%")
                        ->orWhere('city_ar', 'like', "%{$s}%")
                        ->orWhere('city_en', 'like', "%{$s}%")
                        ->orWhere('description_ar', 'like', "%{$s}%")
                        ->orWhere('description_en', 'like', "%{$s}%");
                });
            })
            ->when($filters['city'] ?? null, fn ($q, $c) => $q->where(function ($sub) use ($c) {
                $sub->where('city_ar', $c)->orWhere('city_en', $c);
            }))
            ->when($filters['stars'] ?? null, fn ($q, $s) => $q->where('star_rating', '>=', (int) $s))
            ->when($filters['amenity'] ?? null, function ($q, $a) {
                $q->whereJsonContains('amenities', $a);
            })
            ->latest('published_at')
            ->paginate($filters['per_page'] ?? 12)
            ->through(fn (HotelProfile $h) => $this->formatHotelListItem($h));
    }

    /** تفاصيل فندق + أنواع الغرف المنشورة + المرافق */
    public function show(int $id): array
    {
        $hotel = HotelProfile::query()
            ->published()
            ->with([
                'partner:id,name,name_ar,name_en,city,city_ar,city_en',
                'images'    => fn ($q) => $q->orderBy('sort_order'),
                'roomTypes' => fn ($q) => $q->where('is_published', true)->orderBy('base_price'),
            ])
            ->find($id);

        if (! $hotel) {
            throw new ModelNotFoundException(__('messages.hotel_not_found'));
        }

        return $this->formatHotelDetail($hotel);
    }

    /**
     * التحقق من توفر أنواع الغرف في فترة معيّنة.
     * - يرجع لكل نوع غرفة: عدد الغرف المتاحة + السعر الإجمالي لليالي المحددة.
     * - يستخدم RoomRate لكل يوم في الفترة (لو موجود)، وإلا base_price.
     *
     * @return array<roomType>
     */
    public function checkAvailability(int $hotelId, string $checkIn, string $checkOut): array
    {
        $hotel = HotelProfile::query()->published()->find($hotelId);
        if (! $hotel) {
            throw new ModelNotFoundException(__('messages.hotel_not_found'));
        }

        $checkInDate = Carbon::parse($checkIn);
        $checkOutDate = Carbon::parse($checkOut);

        if ($checkOutDate <= $checkInDate) {
            throw ValidationException::withMessages([
                'check_out' => [__('messages.invalid_date_range')],
            ]);
        }

        $nights = $checkInDate->diffInDays($checkOutDate);
        $dates = [];
        for ($i = 0; $i < $nights; $i++) {
            $dates[] = $checkInDate->copy()->addDays($i)->toDateString();
        }

        $roomTypes = $hotel->roomTypes()
            ->where('is_published', true)
            ->with(['rates' => fn ($q) => $q->whereIn('date', $dates)])
            ->get();

        return $roomTypes->map(function (RoomType $rt) use ($dates, $nights, $checkInDate, $checkOutDate) {
            // احسب سعر كل يوم + تحقق من الإغلاق
            $dailyPrices = [];
            $closed = false;
            foreach ($dates as $date) {
                $rate = $rt->rates->firstWhere('date', $date);
                if ($rate && $rate->isClosed()) {
                    $closed = true;
                    break;
                }
                $dailyPrices[] = $rate ? (float) $rate->price : (float) $rt->base_price;
            }

            if ($closed) {
                return [
                    'id'              => $rt->id,
                    'name'            => $rt->name,
                    'available'       => false,
                    'reason'          => 'closed',
                    'nights'          => $nights,
                    'total_amount'    => null,
                    'price_per_night' => null,
                ];
            }

            $total = round(array_sum($dailyPrices), 2);

            // أقل عدد غرف متاح خلال جميع ليالي الإقامة
            $availablePerNight = [];
            foreach ($dates as $date) {
                $occupied = $rt->bookings()
                    ->where('check_in', '<=', $date)
                    ->where('check_out', '>', $date)
                    ->whereIn('status', [
                        HotelBookingStatus::Confirmed->value,
                        HotelBookingStatus::CheckedIn->value,
                    ])
                    ->count();

                $availablePerNight[] = max(0, (int) $rt->total_rooms - $occupied);
            }

            $available = min($availablePerNight);

            return [
                'id'                => $rt->id,
                'name'              => $rt->name,
                'bed_type'          => $rt->bed_type,
                'area_sqm'          => (float) $rt->area_sqm,
                'max_adults'        => (int) $rt->max_adults,
                'max_children'      => (int) $rt->max_children,
                'breakfast_included'=> (bool) $rt->breakfast_included,
                'available'         => $available > 0,
                'available_rooms'   => $available,
                'nights'            => $nights,
                'price_per_night'   => (float) $rt->base_price,
                'total_amount'      => $available > 0 ? $total : null,
                'image'             => $rt->image_path ? \App\Support\MediaUrl::public($rt->image_path) : null,
            ];
        })->values()->all();
    }

    // ===== 2) الحجز =====

    /**
     * تحقق توفر نوع غرفة واحد في فترة معيّنة (helper للحجز).
     */
    private function checkAvailabilityForRoomType(RoomType $rt, Carbon $checkInDate, Carbon $checkOutDate): array
    {
        if ($checkOutDate <= $checkInDate) {
            return ['available' => false, 'reason' => 'invalid_dates'];
        }

        $nights = $checkInDate->diffInDays($checkOutDate);
        $dates = [];
        for ($i = 0; $i < $nights; $i++) {
            $dates[] = $checkInDate->copy()->addDays($i)->toDateString();
        }

        $rates = $rt->rates()->whereIn('date', $dates)->get()->keyBy('date');

        // تحقق من الإغلاق
        foreach ($dates as $date) {
            $rate = $rates->get($date);
            if ($rate && $rate->isClosed()) {
                return ['available' => false, 'reason' => 'closed'];
            }
        }

        // حساب المتاح لكل ليلة؛ الحجز لا يشغل كل الفترة لمجرد تداخله مع ليلة واحدة
        $availablePerNight = [];
        foreach ($dates as $date) {
            $occupied = $rt->bookings()
                ->where('check_in', '<=', $date)
                ->where('check_out', '>', $date)
                ->whereIn('status', [
                    HotelBookingStatus::Confirmed->value,
                    HotelBookingStatus::CheckedIn->value,
                ])
                ->count();

            $availablePerNight[] = max(0, (int) $rt->total_rooms - $occupied);
        }

        $available = min($availablePerNight);

        return ['available' => $available > 0, 'available_rooms' => $available];
    }

    public function createBooking(Customer $customer, array $data): HotelBooking
    {
        return DB::transaction(function () use ($customer, $data) {
            $rt = RoomType::query()
                ->where('is_published', true)
                ->with('partner')
                ->whereKey($data['room_type_id'])
                ->lockForUpdate()
                ->first();

            if (! $rt) {
                throw ValidationException::withMessages([
                    'room_type_id' => [__('messages.room_type_not_found')],
                ]);
            }

            $checkInDate = Carbon::parse($data['check_in']);
            $checkOutDate = Carbon::parse($data['check_out']);
            if ($checkOutDate <= $checkInDate) {
                throw ValidationException::withMessages([
                    'check_out' => [__('messages.invalid_date_range')],
                ]);
            }
            $nights = $checkInDate->diffInDays($checkOutDate);

            // تحقق التوفر عبر نفس منطق checkAvailability لكن لـ room_type واحدة
            $availability = $this->checkAvailabilityForRoomType($rt, $checkInDate, $checkOutDate);
            if (! $availability['available']) {
                throw ValidationException::withMessages([
                    'room_type_id' => [__('messages.room_not_available')],
                ]);
            }

            $adults   = (int) ($data['adults'] ?? 1);
            $children = (int) ($data['children'] ?? 0);

            if ($adults > $rt->max_adults) {
                throw ValidationException::withMessages([
                    'adults' => [__('messages.room_capacity_exceeded')],
                ]);
            }

            if ($children > $rt->max_children) {
                throw ValidationException::withMessages([
                    'children' => [__('messages.room_capacity_exceeded')],
                ]);
            }

            // احسب السعر من rates
            $dates = [];
            for ($i = 0; $i < $nights; $i++) {
                $dates[] = $checkInDate->copy()->addDays($i)->toDateString();
            }
            $rates = RoomRate::query()
                ->where('room_type_id', $rt->id)
                ->whereIn('date', $dates)
                ->get()
                ->keyBy('date');

            $total = 0;
            foreach ($dates as $date) {
                $rate = $rates->get($date);
                if ($rate && $rate->isClosed()) {
                    throw ValidationException::withMessages([
                        'check_in' => [__('messages.room_rate_closed', ['date' => $date])],
                    ]);
                }
                $total += $rate ? (float) $rate->price : (float) $rt->base_price;
            }
            $total = round($total, 2);
            $commission = round($total * 0.10, 2); // عمولة 10% افتراضيًا (يمكن ربطها بالشريك لاحقًا)

            $guestName = $customer->name;
            $guestPhone = $customer->phone;
            if (! empty($data['traveler_id'])) {
                $traveler = $customer->travelers()->find($data['traveler_id']);
                if ($traveler) {
                    $guestName = $traveler->full_name;
                    $guestPhone = $traveler->phone ?: $customer->phone;
                }
            }

            $booking = HotelBooking::create([
    'reference'          => HotelBooking::generateReference(),
    'partner_id'         => $rt->partner_id,
    'room_type_id'       => $rt->id,
    'room_id'            => null, // يُعيّن عند تخصيص غرفة فعلية
    'customer_id'        => $customer->id,
    'guest_name'         => $guestName,
    'guest_email'        => $customer->email,
    'guest_phone'        => $guestPhone,
    'adults'             => $adults,
    'children'           => $children,
    'check_in'           => $checkInDate,
    'check_out'          => $checkOutDate,
    'nights'             => $nights,
    'total_amount'       => $total,
    'commission_amount'  => $commission,
    'source'             => BookingSource::Traway->value,
    'status'             => HotelBookingStatus::Pending->value,
    'arrival_time'       => $data['arrival_time'] ?? null,
    'notes'              => $data['notes'] ?? null,
]);

            return $booking->fresh([
                'roomType:id,name,name_ar,name_en,bed_type,bed_type_ar,bed_type_en,base_price,max_adults,max_children',
                'partner:id,name,name_ar,name_en,city,city_ar,city_en',
            ]);
        });
    }

   public function myBookings(Customer $customer, array $filters): LengthAwarePaginator
{
    return $customer->hotelBookings()
        ->with([
            'roomType:id,name,name_ar,name_en,base_price,image_path',
            'partner:id,name,name_ar,name_en,city,city_ar,city_en',
            'hotel.images' => fn ($q) => $q->orderByDesc('is_cover')->orderBy('sort_order'),
        ])
        ->when($filters['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
        ->latest()
        ->paginate($filters['per_page'] ?? 15)
        ->through(fn (HotelBooking $b) => $this->formatBooking($b));
}

public function showBooking(Customer $customer, int $id): HotelBooking
{
    $booking = $customer->hotelBookings()
        ->with([
            'roomType:id,name,name_ar,name_en,bed_type,bed_type_ar,bed_type_en,area_sqm,max_adults,max_children,breakfast_included,image_path',
            'partner:id,name,name_ar,name_en,city,city_ar,city_en',
            'hotel.images' => fn ($q) => $q->orderByDesc('is_cover')->orderBy('sort_order'),
        ])
        ->find($id);

    if (! $booking) {
        throw new ModelNotFoundException(__('messages.booking_not_found'));
    }

    return $booking;
}

public function formatBooking(HotelBooking $b): array
{
    return [
        'id'             => $b->id,
        'reference'      => $b->reference,
        'qr_code'        => [
            'payload' => $b->ensureQrToken(),
        ],
        'hotel'          => $this->formatBookingHotel($b),
        'room_type'      => $b->roomType ? [
            'id'         => $b->roomType->id,
            'name'       => $b->roomType->name,
            'base_price' => (float) $b->roomType->base_price,
            'image'      => $b->roomType->image_path ? \App\Support\MediaUrl::public($b->roomType->image_path) : null,
        ] : null,
        'guest_name'     => $b->guest_name,
        'adults'         => (int) $b->adults,
        'children'       => (int) $b->children,
        'check_in'       => $b->check_in?->toIso8601String(),
        'check_out'      => $b->check_out?->toIso8601String(),
        'nights'         => (int) $b->nights,
        'arrival_time'   => $b->arrival_time,
        'total_amount'   => (float) $b->total_amount,
        'status'         => $b->status->value,
        'status_label'   => $b->status->label(),
        'notes'          => $b->notes,
        'created_at'     => $b->created_at?->toIso8601String(),
    ];
}

/**
 * بيانات الفندق داخل الحجز: id ملف الفندق (نفس id في customer/hotels/{id})،
 * الاسم والمدينة وصورة الغلاف. لو الشريك ملوش ملف فندق نرجع اسمه ومدينته و id = null.
 */
private function formatBookingHotel(HotelBooking $b): ?array
{
    $b->loadMissing([
        'hotel.images' => fn ($q) => $q->orderByDesc('is_cover')->orderBy('sort_order'),
    ]);

    $hotel = $b->hotel;

    if (! $hotel) {
        return $b->partner ? [
            'id'          => null,
            'name'        => $b->partner->name,
            'city'        => $b->partner->city,
            'cover_image' => null,
        ] : null;
    }

    $cover = $hotel->images->firstWhere('is_cover', true) ?? $hotel->images->first();

    return [
        'id'          => $hotel->id,
        'name'        => $hotel->name,
        'city'        => $hotel->city,
        'cover_image' => $cover?->path ? \App\Support\MediaUrl::public($cover->path) : null,
    ];
}

    
    public function cancelBooking(Customer $customer, int $id, ?string $reason = null): HotelBooking
    {
        return DB::transaction(function () use ($customer, $id, $reason) {
            $booking = $customer->hotelBookings()
                ->whereKey($id)
                ->lockForUpdate()
                ->first();

            if (! $booking) {
                throw new ModelNotFoundException(__('messages.booking_not_found'));
            }

            if (! in_array($booking->status, [
                HotelBookingStatus::Pending,
                HotelBookingStatus::Confirmed,
            ], true)) {
                throw ValidationException::withMessages([
                    'booking' => [__('messages.booking_cancel_not_allowed')],
                ]);
            }

            $booking->update([
                'status' => HotelBookingStatus::Cancelled,
                'notes' => $reason
                    ? ($booking->notes ? $booking->notes . "\n" : '') . '[إلغاء العميل]: ' . $reason
                    : $booking->notes,
            ]);

            return $booking->fresh(['roomType:id,name,name_ar,name_en', 'partner:id,name,name_ar,name_en']);
        });
    }

    // ===== Helpers =====

    public function formatHotelListItem(HotelProfile $h): array
    {
        $coverImage = $h->relationLoaded('images') ? $h->images->first() : null;

        return [
            'id'           => $h->id,
            'name'         => $h->name,
            'city'         => $h->city,
            'star_rating'  => (int) $h->star_rating,
            'address'      => $h->address,
            'latitude'     => $h->latitude ? (float) $h->latitude : null,
            'longitude'    => $h->longitude ? (float) $h->longitude : null,
            'cover_image'  => $coverImage?->path ? \App\Support\MediaUrl::public($coverImage->path) : null,
            'amenities'    => $h->amenities ?? [],
            'min_price'    => $h->partner?->roomTypes?->min('base_price') ?? null,
        ];
    }

    public function formatHotelDetail(HotelProfile $h): array
    {
        return [
            'id'                => $h->id,
            'name'              => $h->name,
            'city'              => $h->city,
            'address'           => $h->address,
            'star_rating'       => (int) $h->star_rating,
            'description'       => $h->description,
            'amenities'         => $h->amenities ?? [],
            'check_in_time'     => $h->check_in_time,
            'check_out_time'    => $h->check_out_time,
            'reception_phone'   => $h->reception_phone,
            'cancellation_policy' => $h->cancellation_policy,
            'latitude'          => $h->latitude ? (float) $h->latitude : null,
            'longitude'         => $h->longitude ? (float) $h->longitude : null,
            'partner'           => $h->partner ? [
                'id'    => $h->partner->id,
                'name'  => $h->partner->name,
                'phone' => null,
            ] : null,
            'images'            => $h->relationLoaded('images')
                ? $h->images->map(fn ($i) => [
                    'id'       => $i->id,
                    'url'      => \App\Support\MediaUrl::public($i->path),
                    'is_cover' => (bool) $i->is_cover,
                ])->values()->all()
                : [],
            'room_types'        => $h->relationLoaded('roomTypes')
                ? $h->roomTypes->map(fn (RoomType $rt) => [
                    'id'                => $rt->id,
                    'name'              => $rt->name,
                    'bed_type'          => $rt->bed_type,
                    'area_sqm'          => (float) $rt->area_sqm,
                    'max_adults'        => (int) $rt->max_adults,
                    'max_children'      => (int) $rt->max_children,
                    'total_rooms'       => (int) $rt->total_rooms,
                    'base_price'        => (float) $rt->base_price,
                    'breakfast_included'=> (bool) $rt->breakfast_included,
                    'image'             => $rt->image_path ? \App\Support\MediaUrl::public($rt->image_path) : null,
                ])->values()->all()
                : [],
            'published_at'      => $h->published_at?->toIso8601String(),
        ];
    }

   
}
