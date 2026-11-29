<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Controller;
use App\Http\Resources\EsimPackageResource;
use App\Http\Resources\HotelResource;
use App\Http\Resources\TourResource;
use App\Http\Resources\VisaOfferingResource;
use App\Models\Booking;
use App\Models\EsimPackage;
use App\Models\FeaturedDestination;
use App\Models\Hotel;
use App\Models\Review;
use App\Models\SearchEvent;
use App\Models\Tour;
use App\Models\VisaOffering;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class DiscoveryController extends Controller
{
    public function tours(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'q' => ['sometimes', 'string', 'max:100'],
            'city' => ['sometimes', 'string', 'max:100'],
            'country_code' => ['sometimes', 'string', 'size:2'],
            'min_price_cents' => ['sometimes', 'integer', 'min:0'],
            'max_price_cents' => ['sometimes', 'integer', 'min:0'],
            'sort' => ['sometimes', 'in:newest,price_asc,price_desc,rating'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $query = Tour::query()->published()->withCount('reviews');

        if (! empty($validated['q'])) {
            $term = '%'.$validated['q'].'%';
            $query->where(fn ($q) => $q
                ->where('title->en', 'like', $term)
                ->orWhere('title->ar', 'like', $term)
                ->orWhere('destination_city', 'like', $term));
        }

        if (! empty($validated['city'])) {
            $query->where('destination_city', $validated['city']);
        }

        if (! empty($validated['country_code'])) {
            $query->where('country_code', strtoupper($validated['country_code']));
        }

        if (isset($validated['min_price_cents'])) {
            $query->where('price_cents', '>=', (int) $validated['min_price_cents']);
        }

        if (isset($validated['max_price_cents'])) {
            $query->where('price_cents', '<=', (int) $validated['max_price_cents']);
        }

        match ($validated['sort'] ?? 'newest') {
            'price_asc' => $query->orderBy('price_cents'),
            'price_desc' => $query->orderByDesc('price_cents'),
            'rating' => $query->orderByDesc('rating_avg')->orderByDesc('rating_count'),
            default => $query->orderByDesc('published_at')->orderByDesc('id'),
        };

        return TourResource::collection($query->paginate($validated['per_page'] ?? 20));
    }

    public function tour(Tour $tour): TourResource
    {
        abort_unless($tour->status === Tour::STATUS_PUBLISHED, 404);

        return new TourResource($tour->load([
            'itineraryDays',
            'pickupPoints',
            'slots' => fn ($query) => $query->bookable()->orderBy('starts_at'),
            'reviews' => fn ($query) => $query->where('status', Review::STATUS_PUBLISHED)->latest('id')->limit(20),
        ]));
    }

    public function hotels(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'q' => ['sometimes', 'string', 'max:100'],
            'city' => ['sometimes', 'string', 'max:100'],
            'country_code' => ['sometimes', 'string', 'size:2'],
            'star_rating' => ['sometimes', 'integer', 'min:1', 'max:5'],
            'stars' => ['sometimes', 'array'],
            'stars.*' => ['integer', 'min:1', 'max:5'],
            'min_rating' => ['sometimes', 'numeric', 'min:0', 'max:5'],
            'amenities' => ['sometimes', 'array'],
            'amenities.*' => ['string', 'max:50'],
            'free_cancellation' => ['sometimes', 'boolean'],
            'pay_at_hotel' => ['sometimes', 'boolean'],
            'check_in' => ['sometimes', 'date'],
            'check_out' => ['sometimes', 'date', 'after:check_in'],
            'adults' => ['sometimes', 'integer', 'min:1', 'max:20'],
            'children' => ['sometimes', 'integer', 'min:0', 'max:10'],
            'rooms' => ['sometimes', 'integer', 'min:1', 'max:10'],
            'bbox' => ['sometimes', 'array', 'size:4'],
            'bbox.*' => ['numeric'],
            'min_price_cents' => ['sometimes', 'integer', 'min:0'],
            'max_price_cents' => ['sometimes', 'integer', 'min:0'],
            'sort' => ['sometimes', 'in:newest,rating,stars'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $query = Hotel::query()->published()->withCount('roomTypes');

        if (! empty($validated['q'])) {
            $term = '%'.$validated['q'].'%';
            $query->where(fn ($q) => $q
                ->where('name->en', 'like', $term)
                ->orWhere('name->ar', 'like', $term)
                ->orWhere('city', 'like', $term));
        }

        if (! empty($validated['city'])) {
            $query->where('city', $validated['city']);
        }

        if (! empty($validated['country_code'])) {
            $query->where('country_code', strtoupper($validated['country_code']));
        }

        if (! empty($validated['star_rating'])) {
            $query->where('star_rating', (int) $validated['star_rating']);
        }

        if (! empty($validated['stars'])) {
            $query->whereIn('star_rating', array_map('intval', $validated['stars']));
        }

        if (isset($validated['min_rating'])) {
            $query->where('rating_avg', '>=', (float) $validated['min_rating']);
        }

        foreach ($validated['amenities'] ?? [] as $amenity) {
            $query->whereJsonContains('amenities', $amenity);
        }

        $roomFilter = function ($q) use ($validated): void {
            $q->where('is_active', true);
            $guests = (int) ($validated['adults'] ?? 1) + (int) ($validated['children'] ?? 0);

            if ($guests > 1) {
                $q->where('max_occupancy', '>=', $guests);
            }

            if (($validated['free_cancellation'] ?? false) === true) {
                $q->where('cancellation_policy', '!=', 'non_refundable');
            }

            if (($validated['pay_at_hotel'] ?? false) === true) {
                $q->where('allows_pay_at_hotel', true);
            }

            if (! empty($validated['check_in']) && ! empty($validated['check_out'])) {
                $rooms = (int) ($validated['rooms'] ?? 1);
                $q->whereRaw(
                    '(SELECT COALESCE(SUM(hb.rooms), 0) FROM hotel_bookings hb '
                    .'INNER JOIN bookings b ON b.id = hb.booking_id '
                    .'WHERE hb.room_type_id = room_types.id AND hb.check_in < ? AND hb.check_out > ? '
                    .'AND b.status IN (?, ?)) + ? <= room_types.total_units',
                    [
                        $validated['check_out'],
                        $validated['check_in'],
                        Booking::STATUS_CONFIRMED,
                        Booking::STATUS_COMPLETED,
                        $rooms,
                    ],
                );
            }
        };

        if (! empty($validated['free_cancellation'])
            || ! empty($validated['pay_at_hotel'])
            || isset($validated['adults'])
            || (! empty($validated['check_in']) && ! empty($validated['check_out']))) {
            $query->whereHas('roomTypes', $roomFilter);
        }

        if (! empty($validated['bbox'])) {
            $query->withinBounds(
                (float) $validated['bbox'][0],
                (float) $validated['bbox'][1],
                (float) $validated['bbox'][2],
                (float) $validated['bbox'][3],
            );
        }

        if (isset($validated['min_price_cents']) || isset($validated['max_price_cents'])) {
            $query->whereHas('roomTypes', function ($q) use ($validated) {
                $q->where('is_active', true);

                if (isset($validated['min_price_cents'])) {
                    $q->where('base_price_cents', '>=', (int) $validated['min_price_cents']);
                }

                if (isset($validated['max_price_cents'])) {
                    $q->where('base_price_cents', '<=', (int) $validated['max_price_cents']);
                }
            });
        }

        match ($validated['sort'] ?? 'newest') {
            'rating' => $query->orderByDesc('rating_avg')->orderByDesc('rating_count'),
            'stars' => $query->orderByDesc('star_rating'),
            default => $query->orderByDesc('published_at')->orderByDesc('id'),
        };

        return HotelResource::collection($query->paginate($validated['per_page'] ?? 20));
    }

    public function hotel(Hotel $hotel): HotelResource
    {
        abort_unless($hotel->status === Hotel::STATUS_PUBLISHED, 404);

        return new HotelResource($hotel->load([
            'roomTypes' => fn ($query) => $query->where('is_active', true)->with('rates'),
            'reviews' => fn ($query) => $query->where('status', Review::STATUS_PUBLISHED)->latest('id')->limit(20),
        ]));
    }

    public function visaOfferings(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'country_code' => ['sometimes', 'string', 'size:2'],
            'visa_type' => ['sometimes', 'string', 'max:50'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $query = VisaOffering::query()->available()->with('documents');

        if (! empty($validated['country_code'])) {
            $query->where('country_code', strtoupper($validated['country_code']));
        }

        if (! empty($validated['visa_type'])) {
            $query->where('visa_type', $validated['visa_type']);
        }

        return VisaOfferingResource::collection(
            $query->orderBy('country_code')->orderBy('price_cents')->paginate($validated['per_page'] ?? 20)
        );
    }

    public function visaOffering(VisaOffering $offering): VisaOfferingResource
    {
        abort_unless($offering->is_active, 404);

        return new VisaOfferingResource($offering->load('documents'));
    }

    public function esimPackages(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'country_code' => ['sometimes', 'string', 'size:2'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $query = EsimPackage::query()->active();

        if (! empty($validated['country_code'])) {
            $query->where('country_code', strtoupper($validated['country_code']));
        }

        return EsimPackageResource::collection(
            $query->orderBy('country_code')->orderBy('sale_price_cents')->paginate($validated['per_page'] ?? 20)
        );
    }

    public function esimPackage(EsimPackage $package): EsimPackageResource
    {
        abort_unless($package->is_active, 404);

        return new EsimPackageResource($package);
    }

    /**
     * Small cross-catalogue search used by the customer app's search bar.
     */
    public function search(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:100'],
            'limit' => ['sometimes', 'integer', 'min:1', 'max:20'],
            'types' => ['sometimes', 'array', 'min:1'],
            'types.*' => ['string', 'in:tours,hotels,visa,esim,destinations'],
        ]);

        if (isset($request->user()->id)) {
            SearchEvent::create([
                'user_id' => $request->user()->getKey(),
                'query' => $validated['q'],
                'type' => implode(',', $validated['types'] ?? ['tours', 'hotels', 'visa', 'esim', 'destinations']),
                'created_at' => now(),
            ]);
        }

        $term = '%'.$validated['q'].'%';
        $limit = (int) ($validated['limit'] ?? 5);
        $types = $validated['types'] ?? ['tours', 'hotels', 'visa', 'esim', 'destinations'];

        $tours = in_array('tours', $types, true)
            ? Tour::query()->published()
                ->where(fn ($q) => $q->where('title->en', 'like', $term)->orWhere('title->ar', 'like', $term))
                ->limit($limit)->get()
            : collect();

        $hotels = in_array('hotels', $types, true)
            ? Hotel::query()->published()
                ->where(fn ($q) => $q->where('name->en', 'like', $term)->orWhere('name->ar', 'like', $term))
                ->limit($limit)->get()
            : collect();

        $visaOfferings = in_array('visa', $types, true)
            ? VisaOffering::query()->available()
                ->where(fn ($q) => $q
                    ->where('country_code', 'like', strtoupper($term))
                    ->orWhere('visa_type', 'like', $term))
                ->limit($limit)->get()
            : collect();

        $esimPackages = in_array('esim', $types, true)
            ? EsimPackage::query()->active()
                ->where(fn ($q) => $q
                    ->where('name', 'like', $term)
                    ->orWhere('country_code', 'like', strtoupper($term)))
                ->limit($limit)->get()
            : collect();

        $destinations = in_array('destinations', $types, true)
            ? FeaturedDestination::query()->visible()
                ->where(fn ($q) => $q->where('name->en', 'like', $term)
                    ->orWhere('name->ar', 'like', $term)
                    ->orWhere('city', 'like', $term)
                    ->orWhere('country', 'like', $term))
                ->limit($limit)->get()
            : collect();

        return response()->json([
            'data' => [
                'tours' => TourResource::collection($tours),
                'hotels' => HotelResource::collection($hotels),
                'visa_offerings' => VisaOfferingResource::collection($visaOfferings),
                'esim_packages' => EsimPackageResource::collection($esimPackages),
                'destinations' => $destinations,
            ],
            'meta' => [
                'flight_search_available' => false,
            ],
        ]);
    }
}
