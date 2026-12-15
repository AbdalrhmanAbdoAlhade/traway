<?php

namespace App\Services\Customer;

use App\Enums\TripStatus;
use App\Models\Customer;
use App\Models\FeaturedPackage;
use App\Models\PromoCode;
use App\Models\Promotion;
use App\Models\Trip;
use App\Models\TripImage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use App\Models\Booking;

/**
 * خدمة الصفحة الرئيسية للعميل (Home endpoint).
 *
 * تجمع في استدعاء واحد:
 *   - banners          : عروض مميزة للسلايدر الرئيسي
 *   - promotions       : بقية العروض النشطة
 *   - featured_packages: باقات مميزة مرتبة
 *   - destinations     : وجهات شائعة (مستمخرجة من trips + featured_packages)
 *   - promo_codes      : أكواد خصم صالحة الآن (للعرض فقط)
 *   - quick_stats      : إحصائيات سريعة للعميل (لو مسجّل الدخول)
 *
 * الـ endpoint يعمل للضيف والمسجّل معًا — لو مسجّل، يضاف quick_stats + favorites_ids.
 */
class CustomerHomeService
{
    /**
     * تجميع كل بيانات الـ Home.
     *
     * @param Customer|null $customer العميل المسجّل (null لو ضيف)
     */
    public function home(?Customer $customer = null): array
    {
        return [
            'banners'           => $this->banners(),
            'promotions'        => $this->promotions(),
            'featured_packages' => $this->featuredPackages(),
            'destinations'      => $this->destinations(),
            'promo_codes'       => $this->promoCodes(),
            'quick_stats'       => $customer ? $this->quickStats($customer) : null,
            'favorites_ids'     => $customer ? $this->favoritesIds($customer) : null,
          'upcoming_trip' => $customer ? $this->upcomingTrip($customer) : null,
        ];
    }

    // ===== 1) Banners (السلايدر الرئيسي) =====

    /**
     * عروض مميزة (is_featured=1) ونشطة الآن — تظهر في السلايدر العلوي.
     * حد أقصى 5.
     *
     * يجيب الكيانات المرتبطة (trips/hotels/packages/esims) عشان الـ App
     * يقدر يفتح الكيان الصح لما العميل يضغط على الـ banner.
     */
    public function banners(): array
    {
        return Promotion::query()
            ->where('is_featured', true)
            ->where('is_active', true)
            ->where(function (Builder $q) {
                $today = today();
                $q->whereNull('starts_at')->orWhere('starts_at', '<=', $today);
            })
            ->where(function (Builder $q) {
                $today = today();
                $q->whereNull('ends_at')->orWhere('ends_at', '>=', $today);
            })
            ->with(['trips:id,name,name_ar,name_en,destination,destination_ar,destination_en', 'hotels:id,name,name_ar,name_en,city,city_ar,city_en', 'packages:id,name,name_ar,name_en,destination,destination_ar,destination_en', 'esims:id,country,data_amount'])
            ->latest('updated_at')
            ->take(5)
            ->get()
            ->map(fn (Promotion $p) => $this->formatPromotion($p, isBanner: true))
            ->values()
            ->all();
    }

    // ===== 2) Promotions (بقية العروض النشطة) =====

    /**
     * كل العروض النشطة (غير المميزة) — حد أقصى 10.
     */
    public function promotions(): array
    {
        return Promotion::query()
            ->where('is_active', true)
            ->where('is_featured', false)
            ->where(function (Builder $q) {
                $today = today();
                $q->whereNull('starts_at')->orWhere('starts_at', '<=', $today);
            })
            ->where(function (Builder $q) {
                $today = today();
                $q->whereNull('ends_at')->orWhere('ends_at', '>=', $today);
            })
            ->with(['trips:id,name,name_ar,name_en,destination,destination_ar,destination_en', 'hotels:id,name,name_ar,name_en,city,city_ar,city_en', 'packages:id,name,name_ar,name_en,destination,destination_ar,destination_en', 'esims:id,country,data_amount'])
            ->latest('updated_at')
            ->take(10)
            ->get()
            ->map(fn (Promotion $p) => $this->formatPromotion($p, isBanner: false))
            ->values()
            ->all();
    }

    // ===== 3) Featured Packages (الباقات المميزة) =====

    /**
     * باقات مميزة نشطة مرتبة بـ sort_order ثم الأحدث.
     * حد أقصى 8.
     */
    public function featuredPackages(): array
    {
        return FeaturedPackage::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->latest('updated_at')
            ->take(8)
            ->get()
            ->map(fn (FeaturedPackage $p) => $this->formatFeaturedPackage($p))
            ->values()
            ->all();
    }

    // ===== 4) Destinations (الوجهات الشائعة) =====

    /**
     * استمتراج الوجهات من جدولين:
     *  - trips (المنشورة فقط) — تجميع حسب destination
     *  - featured_packages — إضافة وجهات غير موجودة في trips
     *
     * لكل وجهة:
     *   - name
     *   - trips_count (عدد الرحلات المنشورة في الوجهة)
     *   - price_from (أقل سعر رحلة للبالغ في الوجهة)
     *   - image (صورة الغلاف لأول رحلة، أو صورة featured_package)
     */
    public function destinations(): array
    {
        // 1) وجهات من trips المنشورة (مع region + sample trip_id)
        $tripsByDestination = Trip::query()
            ->published()
            ->whereNotNull('destination')
            ->whereRaw("TRIM(destination) != ''")
            ->select(
                DB::raw('destination as destination_raw'),
                'region',
                DB::raw('COUNT(*) as trips_count'),
                DB::raw('MIN(adult_price) as price_from'),
                DB::raw('MIN(id) as sample_id')
            )
            ->groupBy('destination', 'region')
            ->orderByDesc('trips_count')
            ->take(12)
            ->get()
            ->keyBy('destination_raw');

        // 2) وجهات من featured_packages (للإثراء)
        $pkgDestinations = FeaturedPackage::query()
            ->where('is_active', true)
            ->whereNotNull('destination')
            ->pluck('destination')
            ->unique()
            ->values();

        // 3) دمج + إرفاق صورة تمثيلية لكل وجهة
        $destinations = collect();

        foreach ($tripsByDestination as $dest => $row) {
            $tripId = $row->sample_id ?: \App\Models\Trip::query()
                ->where('destination', $dest)
                ->where('status', TripStatus::Published->value)
                ->value('id');

            $image = $tripId
                ? TripImage::query()
                    ->where('trip_id', $tripId)
                    ->where('is_cover', true)
                    ->value('path')
                : null;

            $destinations->push([
                'id'          => (int) $tripId,
                'name'        => trim((string) $dest),
                'region'      => $row->region,
                'slug'        => str()->slug($dest),
                'trips_count' => (int) $row->trips_count,
                'price_from'  => (float) $row->price_from,
                'image'       => $image ? \App\Support\MediaUrl::public($image) : null,
            ]);
        }

        // 4) أضف وجهات featured_packages غير الموجودة في trips
        foreach ($pkgDestinations as $dest) {
            if ($destinations->contains('name', $dest)) {
                continue;
            }
            $pkg = FeaturedPackage::query()
                ->where('is_active', true)
                ->where('destination', $dest)
                ->orderBy('sort_order')
                ->first();

            $destinations->push([
                'id'          => $pkg?->id,
                'name'        => $dest,
                'region'      => null,
                'slug'        => str()->slug($dest),
                'trips_count' => 0,
                'price_from'  => $pkg ? (float) $pkg->price : 0,
                'image'       => $pkg?->image_path ? \App\Support\MediaUrl::public($pkg->image_path) : null,
            ]);
        }

        return $destinations
            ->sortByDesc('trips_count')
            ->take(12)
            ->values()
            ->all();
    }

    // ===== 5) Promo Codes (أكواد خصم صالحة) =====

    /**
     * أكواد خصم صالحة الآن — للعرض فقط (للعميل يعرف أنها متاحة).
     * حد أقصى 6.
     */
    public function promoCodes(): array
    {
        return PromoCode::query()
            ->where('is_active', true)
            ->where(function (Builder $q) {
                $today = today();
                $q->whereNull('starts_at')->orWhere('starts_at', '<=', $today);
            })
            ->where(function (Builder $q) {
                $today = today();
                $q->whereNull('ends_at')->orWhere('ends_at', '>=', $today);
            })
            ->where(function (Builder $q) {
                $q->whereNull('max_uses')->orWhereColumn('used_count', '<', 'max_uses');
            })
            ->latest()
            ->take(6)
            ->get()
            ->map(fn (PromoCode $c) => $this->formatPromoCode($c))
            ->values()
            ->all();
    }

    // ===== 6) Quick Stats (إحصائيات سريعة للعميل) =====

    /**
     * إحصائيات سريعة للعميل المسجّل — تظهر في شريط الـ Home العلوي.
     */
    public function quickStats(Customer $customer): array
    {
        return [
            'favorites_count'        => $customer->favorites()->count(),
            'unread_notifications'   => $customer->notifications()->whereNull('read_at')->count(),
            'open_tickets'           => $customer->supportTickets()->open()->count(),
            'travelers_count'        => $customer->travelers()->count(),
            'upcoming_bookings'      => $this->upcomingBookingsCount($customer),
        ];
    }

    /**
     * قائمة معرّفات المفضّلة الحالية للعميل (لعرض زر القلب مفعّل في الـ Home).
     */
    public function favoritesIds(Customer $customer): array
    {
        return $customer->favorites()
            ->pluck('favoritable_id')
            ->all();
    }
  
  private function upcomingTrip(Customer $customer): ?array
{
    $booking = $customer->bookings()
        ->with([
            'trip.images' => fn ($q) => $q
                ->orderBy('sort_order')
                ->limit(1),
            'departure:id,date,time,location',
            'partner:id,name,name_ar,name_en,city,city_ar,city_en',
        ])
        ->join(
            'trip_departures as upcoming_departures',
            'bookings.departure_id',
            '=',
            'upcoming_departures.id'
        )
        ->whereIn('bookings.status', ['pending', 'confirmed'])
     ->where(function ($q) {
    $q->whereDate('upcoming_departures.date', '>', today())
        ->orWhere(function ($q) {
            $q->whereDate('upcoming_departures.date', today())
                ->where('upcoming_departures.time', '>=', now()->format('H:i'));
        });
})
        ->orderBy('upcoming_departures.date')
        ->orderBy('upcoming_departures.time')
        ->select('bookings.*')
        ->first();

    if (! $booking || ! $booking->departure || ! $booking->trip) {
        return null;
    }

    $trip = $booking->trip;
    $departure = $booking->departure;

    return [
        'booking_id' => $booking->id,
        'reference' => $booking->reference,
        'status' => $booking->status->value,
        'trip' => [
            'id' => $trip->id,
            'name' => $trip->name,
            'destination' => $trip->destination,
            'cover_image' => $trip->images->first()
                ? \App\Support\MediaUrl::public($trip->images->first()->path)
                : null,
        ],
        'departure' => [
            'id' => $departure->id,
            'date' => $departure->date?->format('Y-m-d'),
            'time' => $departure->time,
            'location' => $departure->location,
            'starts_at' => $departure->date
                ? $departure->date->copy()
                    ->setTimeFromTimeString($departure->time)
                    ->toIso8601String()
                : null,
        ],
        'partner' => $booking->partner ? [
            'id' => $booking->partner->id,
            'name' => $booking->partner->name,
            'city' => $booking->partner->city,
        ] : null,
    ];
}

    // ===== Helpers =====

    /** عدد الحجوزات القادمة للعميل (التي لم تُؤكّد/تكتمل بعد) */
    private function upcomingBookingsCount(Customer $customer): int
    {
        return $customer->bookings()
                ->whereIn('status', ['pending', 'confirmed'])
                ->count()
            + $customer->hotelBookings()
                ->whereIn('status', ['pending', 'confirmed'])
                ->count();
    }

    private function formatPromotion(Promotion $p, bool $isBanner): array
    {
        $trips    = $p->relationLoaded('trips')    ? $p->trips    : collect();
        $hotels   = $p->relationLoaded('hotels')   ? $p->hotels   : collect();
        $packages = $p->relationLoaded('packages') ? $p->packages : collect();
        $esims    = $p->relationLoaded('esims')    ? $p->esims    : collect();

        // قائمة موحّدة: [{type, id, name}] — عشان الـ App يفتح الكيان الصح
        $promotables = collect()
            ->merge($trips->map(fn ($t)    => ['type' => 'trip',    'id' => $t->id, 'name' => $t->name, 'destination' => $t->destination]))
            ->merge($hotels->map(fn ($h)   => ['type' => 'hotel',   'id' => $h->id, 'name' => $h->name, 'city' => $h->city]))
            ->merge($packages->map(fn ($k) => ['type' => 'package', 'id' => $k->id, 'name' => $k->name, 'destination' => $k->destination]))
            ->merge($esims->map(fn ($e)    => ['type' => 'esim',    'id' => $e->id, 'name' => $e->country . ' — ' . $e->data_amount]))
            ->values()
            ->all();

        return [
            'id'               => $p->id,
            'title'            => $p->title,
            'service'          => $p->service,
            'destination'      => $p->destination,
            'discount_percent' => (int) $p->discount_percent,
            'image'            => $p->image_path ? \App\Support\MediaUrl::public($p->image_path) : null,
            'is_featured'      => (bool) $p->is_featured,
            'is_banner'        => $isBanner,
            'starts_at'        => $p->starts_at?->toIso8601String(),
            'ends_at'          => $p->ends_at?->toIso8601String(),
            'is_live'          => $p->isLive(),
            // الكيانات المرتبطة (للتنقل مباشرة من البانر للكيان)
            'promotables'      => $promotables,
        ];
    }

    private function formatFeaturedPackage(FeaturedPackage $p): array
    {
        return [
            'id'         => $p->id,
            'name'       => $p->name,
            'destination'=> $p->destination,
            'nights'     => (int) $p->nights,
            'days'       => (int) $p->nights + 1,
            'price'      => (float) $p->price,
            'currency'   => $p->currency,
            'image'      => $p->image_path ? \App\Support\MediaUrl::public($p->image_path) : null,
            'includes'   => $p->includes ?? [],
            'sort_order' => (int) $p->sort_order,
        ];
    }

    private function formatPromoCode(PromoCode $c): array
    {
        return [
            'id'                => $c->id,
            'code'              => $c->code,
            'discount_percent'  => (int) $c->discount_percent,
            'scope'             => $c->scope,
            'applies_to'        => $c->applies_to,
            'remaining_uses'    => $c->max_uses !== null
                ? max(0, (int) $c->max_uses - (int) $c->used_count)
                : null,
            'ends_at'           => $c->ends_at?->toIso8601String(),
            'is_valid'          => $c->isValid(),
        ];
    }
}
