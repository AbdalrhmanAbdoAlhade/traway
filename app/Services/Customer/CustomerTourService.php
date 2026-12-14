<?php

namespace App\Services\Customer;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Customer;
use App\Models\Trip;
use App\Models\TripDeparture;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CustomerTourService
{
    // =====================================================
    // 1. Browse Tours
    // =====================================================

    /**
     * List published tours with filters.
     */
    public function list(array $filters): LengthAwarePaginator
    {
        $sort = $filters['sort'] ?? 'latest';

        return Trip::query()
            ->published()
            ->with([
                'images' => fn ($q) => $q
                    ->orderByDesc('is_cover')
                    ->orderBy('sort_order')
                    ->limit(1),

                'partner:id,name,name_ar,name_en',
            ])
            ->withMin([
                'departures as next_departure_date' => fn ($q) => $q
                    ->where('date', '>=', today())
                    ->where('status', 'available')
                    ->whereColumn('seats_booked', '<', 'seats_total'),
            ], 'date')
            ->when($filters['q'] ?? null, function ($q, $search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('name_ar', 'like', "%{$search}%")
                        ->orWhere('name_en', 'like', "%{$search}%")
                        ->orWhere('destination_ar', 'like', "%{$search}%")
                        ->orWhere('destination_en', 'like', "%{$search}%")
                        ->orWhere('description_ar', 'like', "%{$search}%")
                        ->orWhere('description_en', 'like', "%{$search}%");
                });
            })
            ->when(
                $filters['destination'] ?? null,
                fn ($q, $destination) => $q->where(function ($sub) use ($destination) {
                    $sub->where('destination_ar', $destination)
                        ->orWhere('destination_en', $destination);
                })
            )
            ->when(
                $filters['type'] ?? null,
                fn ($q, $type) => $q->where('type', $type)
            )
            ->when(
                $filters['min_price'] ?? null,
                fn ($q, $price) => $q->where('adult_price', '>=', $price)
            )
            ->when(
                $filters['max_price'] ?? null,
                fn ($q, $price) => $q->where('adult_price', '<=', $price)
            )
            ->when(
                filter_var($filters['featured'] ?? false, FILTER_VALIDATE_BOOLEAN),
                fn ($q) => $q->where('is_featured', true)
            )
            ->when($sort === 'latest', fn ($q) => $q->latest('published_at'))
            ->when($sort === 'price_asc', fn ($q) => $q->orderBy('adult_price'))
            ->when($sort === 'price_desc', fn ($q) => $q->orderByDesc('adult_price'))
            ->when($sort === 'top_rated', fn ($q) => $q
                ->orderByDesc('rating')
                ->orderByDesc('reviews_count')
            )
            ->when($sort === 'popular', fn ($q) => $q
                ->withCount('bookings')
                ->orderByDesc('bookings_count')
            )
            ->paginate($filters['per_page'] ?? 12)
            ->through(fn (Trip $trip) => $this->formatListItem($trip));
    }

    /**
     * Show tour details.
     */
    public function show(int $id): array
    {
        $trip = Trip::query()
            ->published()
            ->with([
                'images' => fn ($q) => $q->orderBy('sort_order'),
                'partner:id,name,name_ar,name_en,city,city_ar,city_en',
                'itineraries' => fn ($q) => $q
                    ->orderBy('day')
                    ->orderBy('sort_order'),

                'departures' => fn ($q) => $q
                    ->where('date', '>=', today())
                    ->where('status', 'available')
                    ->whereColumn('seats_booked', '<', 'seats_total')
                    ->orderBy('date')
                    ->orderBy('time')
                    ->take(20),
            ])
            ->find($id);

        if (! $trip) {
            throw new ModelNotFoundException(__('messages.tour_not_found'));
        }

        return $this->formatDetail($trip);
    }

    /**
     * Available destinations.
     */
    public function destinations(): array
    {
        return Trip::query()
            ->published()
            ->where(function ($q) {
                $q->whereNotNull('destination_ar')->orWhereNotNull('destination_en');
            })
            ->select(
                'destination_ar',
                'destination_en',
                'region',
                DB::raw('COUNT(*) as trips_count'),
                DB::raw('MIN(adult_price) as price_from'),
                DB::raw('MIN(id) as sample_id')
            )
            ->groupBy('destination_ar', 'destination_en', 'region')
            ->orderByDesc('trips_count')
            ->get()
            ->map(fn ($row) => [
                'id'           => (int) $row->sample_id,
                'name'         => Trip::localizedValue($row->destination_ar, $row->destination_en),
                'region'       => $row->region,
                'trips_count'  => (int) $row->trips_count,
                'price_from'   => (float) $row->price_from,
            ])
            ->all();
    }

    // =====================================================
    // 2. Booking
    // =====================================================

    /**
     * Create a tour booking.
     */
    public function createBooking(Customer $customer, array $data): Booking
    {
        return DB::transaction(function () use ($customer, $data) {

            // Validate passenger counts
            $adults = (int) ($data['adults'] ?? 1);
            $children = (int) ($data['children'] ?? 0);

            if ($adults < 1 || $children < 0) {
                throw ValidationException::withMessages([
                    'adults' => ['Invalid passenger count.'],
                ]);
            }

            $seatsNeeded = $adults + $children;

            // Get published trip
            $trip = Trip::query()
                ->published()
                ->find($data['trip_id']);

            if (! $trip) {
                throw ValidationException::withMessages([
                    'trip_id' => [__('messages.tour_not_found')],
                ]);
            }

            // Check maximum group size
            if (
                $trip->max_group_size &&
                $seatsNeeded > (int) $trip->max_group_size
            ) {
                throw ValidationException::withMessages([
                    'adults' => ['Passenger count exceeds the maximum group size.'],
                ]);
            }

            // Lock departure to prevent concurrent overbooking
            $departure = $trip->departures()
                ->where('id', $data['departure_id'])
                ->where('date', '>=', today())
                ->lockForUpdate()
                ->first();

            if (! $departure || $departure->status !== 'available') {
                throw ValidationException::withMessages([
                    'departure_id' => [__('messages.departure_not_available')],
                ]);
            }

            // Check available seats
            $availableSeats = max(
                0,
                (int) $departure->seats_total - (int) $departure->seats_booked
            );

            if ($availableSeats < $seatsNeeded) {
                throw ValidationException::withMessages([
                    'departure_id' => [__('messages.no_seats_available')],
                ]);
            }

            // Calculate booking total
            $total = round(
                ($adults * (float) $trip->adult_price) +
                ($children * (float) $trip->child_price),
                2
            );

            $commission = round(
                $total * (float) $trip->commission_rate / 100,
                2
            );

            // Resolve traveler information
            $traveler = app(\App\Support\TravelerResolver::class)
                ->resolve(
                    $customer,
                    isset($data['traveler_id'])
                        ? (int) $data['traveler_id']
                        : null,
                    ['name', 'phone']
                );

            // Create booking
            $booking = Booking::create([
                'reference' => Booking::generateReference(),
                'partner_id' => $trip->partner_id,
                'trip_id' => $trip->id,
                'departure_id' => $departure->id,
                'customer_id' => $customer->id,
                'client_name' => $traveler->full_name,
                'client_phone' => $traveler->phone,
                'client_email' => $customer->email,
                'adults' => $adults,
                'children' => $children,
                'total_amount' => $total,
                'commission_amount' => $commission,
                'status' => BookingStatus::Pending->value,
                'notes' => $data['notes'] ?? null,
            ]);

            // Reserve seats
            $newBookedSeats = (int) $departure->seats_booked + $seatsNeeded;

            $departure->update([
                'seats_booked' => $newBookedSeats,
                'status' => $newBookedSeats >= (int) $departure->seats_total
                    ? 'full'
                    : 'available',
            ]);

            return $booking->fresh([
                'trip:id,name_ar,name_en,destination_ar,destination_en,region,duration,meeting_time_ar,meeting_time_en,free_cancellation_hours,adult_price,child_price',
                'departure:id,date,time,location',
            ]);
        }, 3);
    }

    // =====================================================
    // 3. Customer Bookings
    // =====================================================

    /**
     * List customer bookings.
     */
    public function myBookings(
        Customer $customer,
        array $filters
    ): LengthAwarePaginator {
        return $customer->bookings()
            ->with([
                'trip:id,name_ar,name_en,destination_ar,destination_en,region,duration,meeting_time_ar,meeting_time_en,free_cancellation_hours,adult_price,child_price,type',

                'trip.images' => fn ($q) => $q
                    ->orderBy('sort_order')
                    ->limit(1),

                'departure:id,date,time,location',
                'partner:id,name,name_ar,name_en,city,city_ar,city_en',
            ])
            ->when(
                $filters['status'] ?? null,
                fn ($q, $status) => $q->where('status', $status)
            )
            ->latest()
            ->paginate($filters['per_page'] ?? 15)
            ->through(fn (Booking $booking) => $this->formatBooking($booking));
    }

   /**
 * Show a customer's booking.
 */
public function showBooking(Customer $customer, int $id): Booking
{
    $booking = $customer->bookings()
        ->with([
            'trip:id,name_ar,name_en,destination_ar,destination_en,region,adult_price,child_price,type,duration,meeting_time_ar,meeting_time_en,free_cancellation_hours,description,inclusions',
            'trip.images',
            'trip.itineraries' => fn ($q) => $q->orderBy('day'),
            'departure:id,date,time,location,seats_total,seats_booked',
            'partner:id,name,name_ar,name_en,city,city_ar,city_en',
        ])
        ->find($id);

    if (! $booking) {
        throw new ModelNotFoundException(__('messages.booking_not_found'));
    }

    return $booking;
}


      /**
       * Cancel a pending or confirmed booking within the free-cancellation window.
       */
      public function cancelBooking(
          Customer $customer,
          int $id,
          ?string $reason = null
      ): Booking {
          return DB::transaction(function () use ($customer, $id, $reason) {

              $booking = $customer->bookings()
                  ->where('id', $id)
                  ->lockForUpdate()
                  ->first();

              if (! $booking) {
                  throw new ModelNotFoundException(__('messages.booking_not_found'));
              }

              if (! in_array($booking->status, [
                  BookingStatus::Pending,
                  BookingStatus::Confirmed,
              ], true)) {
                  throw ValidationException::withMessages([
                      'booking' => [__('messages.booking_cancel_not_allowed')],
                  ]);
              }

              $departure = TripDeparture::query()
                  ->where('id', $booking->departure_id)
                  ->lockForUpdate()
                  ->first();

              if (! $departure) {
                  throw ValidationException::withMessages([
                      'booking' => [__('messages.booking_cancel_not_allowed')],
                  ]);
              }

              $trip = Trip::query()->find($booking->trip_id);

              if (! $trip) {
                  throw ValidationException::withMessages([
                      'booking' => [__('messages.booking_cancel_not_allowed')],
                  ]);
              }

             
         
$freeCancellationHours = (int) $trip->free_cancellation_hours;

// صفر يعني عدم السماح بالإلغاء المجاني نهائيًا.
if ($freeCancellationHours <= 0) {
    throw ValidationException::withMessages([
        'booking' => [__('messages.booking_cancel_not_allowed')],
    ]);
}

$departureAt = \Illuminate\Support\Carbon::parse(
    $departure->date->format('Y-m-d') . ' ' . $departure->time
);

$cancellationDeadline = $departureAt->copy()
    ->subHours($freeCancellationHours);

if (now()->greaterThan($cancellationDeadline)) {
    throw ValidationException::withMessages([
        'booking' => [__('messages.booking_cancel_not_allowed')],
    ]);
}

              $booking->update([
                  'status' => BookingStatus::Cancelled->value,
                  'notes' => $reason
                      ? trim(($booking->notes ?? '') . "\n[إلغاء العميل]: " . $reason)
                      : $booking->notes,
              ]);

              $seats = (int) $booking->adults + (int) $booking->children;

              $newBookedSeats = max(
                  0,
                  (int) $departure->seats_booked - $seats
              );

              $departure->update([
                  'seats_booked' => $newBookedSeats,
                  'status' => $newBookedSeats >= (int) $departure->seats_total
                      ? 'full'
                      : 'available',
              ]);

              return $booking->fresh([
                  'trip:id,name_ar,name_en,destination_ar,destination_en,region,duration,meeting_time_ar,meeting_time_en,free_cancellation_hours',
                  'departure:id,date,time',
              ]);
          }, 3);
      }
/**
 * أقرب رحلة قادمة للعميل: حجز معلّق أو مؤكد وميعاد المغادرة (تاريخ + وقت) لم يفت.
 * يرجع null لو مفيش.
 */
public function nextTrip(Customer $customer): ?array
{
    $departureColumn = fn (string $column) => TripDeparture::query()
        ->select($column)
        ->whereColumn('trip_departures.id', 'bookings.departure_id');

    $booking = $customer->bookings()
        ->with([
            'trip:id,name_ar,name_en,destination_ar,destination_en,region,duration,meeting_time_ar,meeting_time_en,free_cancellation_hours',
            'trip.images',
            'departure:id,date,time,location',
            'partner:id,name,name_ar,name_en,city,city_ar,city_en',
        ])
        ->whereIn('status', [BookingStatus::Pending->value, BookingStatus::Confirmed->value])
        ->whereHas('departure', fn ($q) => $q->whereDate('date', '>=', today()))
        ->orderBy($departureColumn('date'))
        ->orderBy($departureColumn('time'))
        ->limit(20)
        ->get()
        ->first(function (Booking $b) {
            if (! $b->trip || ! $b->departure?->date || ! $b->departure->time) {
                return false;
            }

            return \Illuminate\Support\Carbon::parse(
                $b->departure->date->format('Y-m-d') . ' ' . $b->departure->time
            )->greaterThanOrEqualTo(now());
        });

    if (! $booking) {
        return null;
    }

    $trip = $booking->trip;
    $departure = $booking->departure;

    $departureAt = \Illuminate\Support\Carbon::parse(
        $departure->date->format('Y-m-d') . ' ' . $departure->time
    );

    $freeHours = (int) $trip->free_cancellation_hours;
    $freeUntil = $freeHours > 0 ? $departureAt->copy()->subHours($freeHours) : null;
    $cover = $trip->images->first();

    return [
        'type' => 'tour',
        'id' => $booking->id,
        'reference' => $booking->reference,
        'status' => $booking->status->value,
        'adults' => (int) $booking->adults,
        'children' => (int) $booking->children,
        'total_amount' => (float) $booking->total_amount,
        'trip' => [
            'id' => $trip->id,
            'name' => $trip->name,
            'destination' => $trip->destination,
            'region' => $trip->region,
            'duration' => $trip->duration,
            'meeting_time' => $trip->meeting_time,
            'cover_image' => $cover?->path
                ? \App\Support\MediaUrl::public($cover->path)
                : null,
        ],
        'departure' => [
            'id' => $departure->id,
            'date' => $departure->date->format('Y-m-d'),
            'time' => $departure->time,
            'location' => $departure->location,
            'starts_at' => $departureAt->toIso8601String(),
        ],
        'partner' => $booking->partner ? [
            'id' => $booking->partner->id,
            'name' => $booking->partner->name,
            'city' => $booking->partner->city,
        ] : null,
        'days_left' => max(0, (int) now()->startOfDay()->diffInDays($departureAt->copy()->startOfDay())),
        'free_cancellation_hours' => $freeHours,
        'free_cancellation_until' => $freeUntil?->toIso8601String(),
        'can_cancel_free' => $freeUntil !== null && now()->lessThanOrEqualTo($freeUntil),
    ];
}

    // =====================================================
    // 4. Formatting Helpers
    // =====================================================

    public function formatListItem(Trip $t): array
    {
        $coverImage = $t->relationLoaded('images')
            ? ($t->images->firstWhere('is_cover', true) ?? $t->images->first())
            : null;

        $nextDeparture = $t->next_departure_date
            ?? ($t->relationLoaded('departures')
                ? $t->departures
                    ->firstWhere('date', '>=', today())
                    ?->date
                    ?->format('Y-m-d')
                : null);

        return [
            'id' => $t->id,
            'name' => $t->name,
            'destination' => $t->destination,
            'region' => $t->region,
            'type' => $t->type?->value,
            'duration' => $t->duration,
            'meeting_time' => $t->meeting_time,
            'free_cancellation_hours' => (int) $t->free_cancellation_hours,
            'adult_price' => (float) $t->adult_price,
            'child_price' => (float) $t->child_price,
            'max_group_size' => (int) $t->max_group_size,
            'rating' => (float) $t->rating,
            'reviews_count' => (int) $t->reviews_count,
            'is_featured' => (bool) $t->is_featured,
            'guide_languages' => $this->guideLanguages($t),
            'guide_languages_labels' => $this->guideLanguageLabels($t),
            'cover_image' => $coverImage?->path
                ? \App\Support\MediaUrl::public($coverImage->path)
                : null,
            'partner_name' => $t->partner?->name,
            'has_departures' => $nextDeparture !== null,
            'next_departure' => $nextDeparture
                ? substr((string) $nextDeparture, 0, 10)
                : null,
            'published_at' => $t->published_at?->toIso8601String(),
        ];
    }

    public function formatDetail(Trip $t): array
    {
        $departures = $t->relationLoaded('departures')
            ? $t->departures
                ->map(fn (TripDeparture $d) => $this->formatDeparture($d, $t))
                ->values()
            : collect();

        return [
            'id' => $t->id,
            'name' => $t->name,
            'destination' => $t->destination,
            'region' => $t->region,
            'type' => $t->type?->value,
            'duration' => $t->duration,
            'meeting_time' => $t->meeting_time,
            'free_cancellation_hours' => (int) $t->free_cancellation_hours,
            'description' => $t->description,
            'adult_price' => (float) $t->adult_price,
            'child_price' => (float) $t->child_price,
            'max_group_size' => (int) $t->max_group_size,
            'commission_rate' => (float) $t->commission_rate,
            'rating' => (float) $t->rating,
            'reviews_count' => (int) $t->reviews_count,
            'is_featured' => (bool) $t->is_featured,
            'guide_languages' => $this->guideLanguages($t),
            'guide_languages_labels' => $this->guideLanguageLabels($t),
            'inclusions' => $t->inclusions ?? [],

            'images' => $t->relationLoaded('images')
                ? $t->images->map(fn ($i) => [
                    'id' => $i->id,
                    'url' => \App\Support\MediaUrl::public($i->path),
                    'is_cover' => (bool) $i->is_cover,
                ])->values()->all()
                : [],

            'partner' => $t->partner ? [
                'id' => $t->partner->id,
                'name' => $t->partner->name,
                'city' => $t->partner->city,
            ] : null,

            'itineraries' => $t->relationLoaded('itineraries')
                ? $t->itineraries->map(fn ($it) => [
                    'day' => (int) $it->day,
                    'title' => $it->title,
                    'description' => $it->description,
                    'sort_order' => (int) $it->sort_order,
                ])->values()->all()
                : [],

            'has_departures' => $departures->isNotEmpty(),
            'departure_times' => $departures
                ->pluck('time')
                ->unique()
                ->sort()
                ->values()
                ->all(),

            'upcoming_departures' => $departures->all(),
            'published_at' => $t->published_at?->toIso8601String(),
        ];
    }

    private function formatDeparture(TripDeparture $d, Trip $t): array
    {
        $available = $d->seatsAvailable();

        return [
            'id' => $d->id,
            'date' => $d->date?->format('Y-m-d'),
            'time' => $d->time,
            'starts_at' => $d->date
                ? $d->date->copy()
                    ->setTimeFromTimeString($d->time)
                    ->toIso8601String()
                : null,
            'location' => $d->location,
            'seats_total' => (int) $d->seats_total,
            'seats_booked' => (int) $d->seats_booked,
            'seats_available' => $available,
            'is_available' => $d->status === 'available' && $available > 0,
            'adult_price' => (float) $t->adult_price,
            'child_price' => (float) $t->child_price,
        ];
    }

    private function guideLanguages(Trip $t): array
    {
        $value = $t->guide_languages;

        if (is_string($value)) {
            $value = json_decode($value, true);
        }

        return is_array($value) ? array_values($value) : [];
    }

    private function guideLanguageLabels(Trip $t): array
    {
        $labels = [
            'ar' => 'العربية',
            'en' => 'English',
            'fr' => 'Français',
            'de' => 'Deutsch',
            'es' => 'Español',
            'it' => 'Italiano',
            'ru' => 'Русский',
            'tr' => 'Türkçe',
            'zh' => '中文',
        ];

        return collect($this->guideLanguages($t))
            ->map(fn ($code) => $labels[$code] ?? $code)
            ->values()
            ->all();
    }

   public function formatBooking(Booking $b): array
{
    $freeHours = $b->trip ? (int) $b->trip->free_cancellation_hours : 0;
    $freeUntil = null;

    if ($freeHours > 0 && $b->departure?->date && $b->departure->time) {
        $freeUntil = \Illuminate\Support\Carbon::parse(
            $b->departure->date->format('Y-m-d') . ' ' . $b->departure->time
        )->subHours($freeHours);
    }

    $cancellable = in_array($b->status, [
        BookingStatus::Pending,
        BookingStatus::Confirmed,
    ], true);

    return [
        'id' => $b->id,
        'reference' => $b->reference,
        'qr_code' => [
            'payload' => $b->ensureQrToken(),
        ],
        'trip' => $b->trip ? [
            'id' => $b->trip->id,
            'name' => $b->trip->name,
            'destination' => $b->trip->destination,
            'region' => $b->trip->region,
            'duration' => $b->trip->duration,
            'meeting_time' => $b->trip->meeting_time,
            'free_cancellation_hours' => $freeHours,
            'cover_image' => $b->trip->relationLoaded('images')
                && $b->trip->images->isNotEmpty()
                    ? \App\Support\MediaUrl::public(
                        $b->trip->images->first()->path
                    )
                    : null,
        ] : null,

        'departure' => $b->departure ? [
            'id' => $b->departure->id,
            'date' => $b->departure->date?->toIso8601String(),
            'time' => $b->departure->time,
            'location' => $b->departure->location,
        ] : null,

        'partner' => $b->partner ? [
            'id' => $b->partner->id,
            'name' => $b->partner->name,
            'city' => $b->partner->city,
        ] : null,

        'adults' => (int) $b->adults,
        'children' => (int) $b->children,
        'total_amount' => (float) $b->total_amount,
        'status' => $b->status->value,
        'status_label' => $b->status->label(),
        'free_cancellation_until' => $freeUntil?->toIso8601String(),
        'can_cancel_free' => $cancellable
            && $freeUntil !== null
            && now()->lessThanOrEqualTo($freeUntil),
        'notes' => $b->notes,
        'created_at' => $b->created_at?->toIso8601String(),
    ];
}
}
