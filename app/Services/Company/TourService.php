<?php

namespace App\Services\Company;

use App\Events\Tours\TourSubmittedForReview;
use App\Exceptions\BusinessRuleException;
use App\Models\Tour;
use App\Models\TourBooking;
use App\Models\TourPickupPoint;
use App\Models\TourSlot;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class TourService
{
    public function listForOrganization(int $organizationId, array $filters = [])
    {
        $query = Tour::query()
            ->where('organization_id', $organizationId);

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['search'])) {
            $search = trim($filters['search']);
            $term = "%{$search}%";

            $query->where(function (Builder $subQuery) use ($term) {
                $subQuery
                    ->where('title->ar', 'like', $term)
                    ->orWhere('title->en', 'like', $term)
                    ->orWhere('destination_city', 'like', $term)
                    ->orWhere('country_code', 'like', $term);
            });
        }

        return $query
            ->withCount([
                'slots',
                'itineraryDays',
                'bookings',
            ])
            ->orderByDesc('id')
            ->paginate($filters['per_page'] ?? 20);
    }

    public function findForOrganization(int $organizationId, int $tourId): Tour
    {
        return Tour::query()
            ->where('organization_id', $organizationId)
            ->with([
                'slots' => fn ($query) => $query->orderBy('starts_at'),
                'itineraryDays',
                'pickupPoints',
                'inclusions',
            ])
            ->findOrFail($tourId);
    }

    public function create(int $organizationId, array $data): Tour
    {
        $attributes = $this->tourAttributes($data);

        return DB::transaction(function () use ($organizationId, $attributes) {
            $tour = Tour::create([
                ...$attributes,
                'organization_id' => $organizationId,
                'status' => Tour::STATUS_DRAFT,
            ]);

            return $tour->fresh([
                'slots',
                'itineraryDays',
                'pickupPoints',
                'inclusions',
            ]);
        });
    }

    public function update(Tour $tour, array $data): Tour
    {
        $this->ensureEditable($tour);

        $attributes = $this->tourAttributes($data);

        if ($attributes !== []) {
            $tour->update($attributes);
        }

        return $tour->fresh([
            'slots',
            'itineraryDays',
            'pickupPoints',
            'inclusions',
        ]);
    }

    private function tourAttributes(array $data): array
    {
        $allowed = [
            'title',
            'description',
            'country_code',
            'destination_city',
            'duration_minutes',
            'group_size_max',
            'price_cents',
            'child_price_cents',
            'cover_image',
            'gallery',
        ];

        return array_intersect_key($data, array_flip($allowed));
    }

    private function ensureEditable(Tour $tour): void
    {
        if (in_array($tour->status, [
            Tour::STATUS_PUBLISHED,
            Tour::STATUS_IN_REVIEW,
            Tour::STATUS_EXPIRED,
        ], true)) {
            throw new BusinessRuleException(
                'This tour cannot be edited in its current status.'
            );
        }
    }

    private function ensureSlotsManageable(Tour $tour): void
    {
        if (! in_array($tour->status, [
            Tour::STATUS_DRAFT,
            Tour::STATUS_REJECTED,
            Tour::STATUS_DOCUMENTS_REQUIRED,
            Tour::STATUS_PUBLISHED,
        ], true)) {
            throw new BusinessRuleException(
                'Slots cannot be managed while the tour is in its current status.'
            );
        }
    }

    public function submitForReview(Tour $tour): Tour
    {
        return DB::transaction(function () use ($tour) {
            $lockedTour = Tour::query()
                ->whereKey($tour->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($lockedTour->status, [
                Tour::STATUS_DRAFT,
                Tour::STATUS_REJECTED,
                Tour::STATUS_DOCUMENTS_REQUIRED,
            ], true)) {
                throw new BusinessRuleException(
                    "This tour cannot be submitted from status: {$lockedTour->status}."
                );
            }

            $hasBookableSlot = $lockedTour->slots()
                ->bookable()
                ->exists();

            if (! $hasBookableSlot) {
                throw new BusinessRuleException(
                    'A tour must have at least one future open slot with available seats before submission.'
                );
            }

            $lockedTour->update([
                'status' => Tour::STATUS_IN_REVIEW,
                'submitted_at' => now(),
                'rejection_reason' => null,
            ]);

            DB::afterCommit(fn () => event(new TourSubmittedForReview($lockedTour)));

            return $lockedTour->fresh([
                'slots',
                'itineraryDays',
                'pickupPoints',
            ]);
        });
    }

    public function delete(Tour $tour): void
    {
        DB::transaction(function () use ($tour) {
            $lockedTour = Tour::query()
                ->whereKey($tour->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (in_array($lockedTour->status, [
                Tour::STATUS_PUBLISHED,
                Tour::STATUS_IN_REVIEW,
            ], true)) {
                throw new BusinessRuleException(
                    'Published or in-review tours cannot be deleted.'
                );
            }

            if ($lockedTour->bookings()->exists()) {
                throw new BusinessRuleException(
                    'A tour with existing bookings cannot be deleted.'
                );
            }

            $lockedTour->delete();
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Slots
    |--------------------------------------------------------------------------
    */

    public function addSlot(Tour $tour, array $data): TourSlot
    {
        $this->ensureSlotsManageable($tour);

        return $tour->slots()->create([
            'starts_at' => $data['starts_at'],
            'capacity' => $data['capacity'],
            'status' => $data['status'] ?? TourSlot::STATUS_OPEN,
        ]);
    }

    public function findSlot(Tour $tour, int $slotId): TourSlot
    {
        return $tour->slots()
            ->whereKey($slotId)
            ->firstOrFail();
    }

    public function updateSlot(
        Tour $tour,
        int $slotId,
        array $data
    ): TourSlot {
        return DB::transaction(function () use ($tour, $slotId, $data) {
            $this->ensureSlotsManageable($tour);

            $slot = $tour->slots()
                ->whereKey($slotId)
                ->lockForUpdate()
                ->firstOrFail();

            $bookedCount = (int) $slot->booked_count;

            if (
                array_key_exists('capacity', $data)
                && (int) $data['capacity'] < $bookedCount
            ) {
                throw new BusinessRuleException(
                    'Capacity cannot be lower than the existing booked count.'
                );
            }

            if ($bookedCount > 0 && array_key_exists('starts_at', $data)) {
                throw new BusinessRuleException(
                    'A slot with existing bookings cannot have its start time changed.'
                );
            }

            if (
                $bookedCount > 0
                && ($data['status'] ?? null) === TourSlot::STATUS_CANCELLED
            ) {
                throw new BusinessRuleException(
                    'A slot with existing bookings cannot be cancelled directly.'
                );
            }

            $slot->update(array_intersect_key($data, array_flip([
                'starts_at',
                'capacity',
                'status',
            ])));

            return $slot->fresh();
        });
    }

    public function deleteSlot(Tour $tour, int $slotId): void
    {
        DB::transaction(function () use ($tour, $slotId) {
            $this->ensureSlotsManageable($tour);

            $slot = $tour->slots()
                ->whereKey($slotId)
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $slot->booked_count > 0) {
                throw new BusinessRuleException(
                    'A slot with existing bookings cannot be deleted.'
                );
            }
            if (TourBooking::query()
                ->where('tour_slot_id', $slot->getKey())
                ->exists()) {
                throw new BusinessRuleException(
                    'A slot referenced by bookings cannot be deleted.'
                );
            }

            $slot->delete();
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Itinerary
    |--------------------------------------------------------------------------
    */

    public function setItinerary(Tour $tour, array $days): Tour
    {
        $this->ensureEditable($tour);

        return DB::transaction(function () use ($tour, $days) {
            $tour->itineraryDays()->delete();

            foreach ($days as $index => $day) {
                $tour->itineraryDays()->create([
                    'day_number' => $day['day_number'] ?? ($index + 1),
                    'title' => $day['title'],
                    'description' => $day['description'] ?? null,
                ]);
            }

            return $tour->fresh([
                'itineraryDays',
                'slots',
                'pickupPoints',
            ]);
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Inclusions
    |--------------------------------------------------------------------------
    */

    /**
     * @param  array<int, array{label: array<string, string>, is_included?: bool, sort_order?: int}>  $items
     */
    public function setInclusions(Tour $tour, array $items): Tour
    {
        $this->ensureEditable($tour);

        return DB::transaction(function () use ($tour, $items): Tour {
            $tour->inclusions()->delete();

            foreach ($items as $index => $item) {
                $tour->inclusions()->create([
                    'label' => $item['label'],
                    'is_included' => (bool) ($item['is_included'] ?? true),
                    'sort_order' => (int) ($item['sort_order'] ?? $index),
                ]);
            }

            return $tour->fresh(['inclusions']);
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Pickup points
    |--------------------------------------------------------------------------
    */

    public function addPickupPoint(Tour $tour, array $data): TourPickupPoint
    {
        $this->ensureEditable($tour);

        return $tour->pickupPoints()->create([
            'name' => $data['name'],
            'latitude' => $data['latitude'] ?? null,
            'longitude' => $data['longitude'] ?? null,
            'sort_order' => $data['sort_order'] ?? ($tour->pickupPoints()->max('sort_order') + 1),
        ]);
    }

    public function updatePickupPoint(Tour $tour, int $pickupPointId, array $data): TourPickupPoint
    {
        $this->ensureEditable($tour);

        $point = $tour->pickupPoints()->whereKey($pickupPointId)->firstOrFail();

        $point->update(array_intersect_key($data, array_flip([
            'name',
            'latitude',
            'longitude',
            'sort_order',
        ])));

        return $point->fresh();
    }

    public function deletePickupPoint(Tour $tour, int $pickupPointId): void
    {
        $this->ensureEditable($tour);

        $tour->pickupPoints()->whereKey($pickupPointId)->firstOrFail()->delete();
    }

    /*
    |--------------------------------------------------------------------------
    | Gallery media
    |--------------------------------------------------------------------------
    */

    /**
     * Store uploaded images and append their public URLs to the tour gallery.
     *
     * @param  array<int, UploadedFile>  $files
     */
    public function addMedia(Tour $tour, array $files): Tour
    {
        $this->ensureEditable($tour);

        $gallery = $tour->gallery ?? [];

        if (count($gallery) + count($files) > 30) {
            throw new BusinessRuleException('A tour can have at most 30 gallery images.');
        }

        foreach ($files as $file) {
            $path = $file->store('tours/'.$tour->getKey(), 'public');
            $gallery[] = Storage::disk('public')->url($path);
        }

        $tour->update(['gallery' => array_values($gallery)]);

        return $tour->fresh();
    }
}
