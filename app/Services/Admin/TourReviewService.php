<?php

namespace App\Services\Admin;

use App\Exceptions\BusinessRuleException;
use App\Models\Tour;
use App\Models\User;
use App\Services\Support\NotificationService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Platform-side tour moderation (D21 hand-off).
 *
 * The company owns the content and submits a tour; only platform staff may
 * approve/reject/publish it. A published tour is customer-visible exactly when
 * its status is published, so these transitions are the only publishing path.
 */
class TourReviewService
{
    public function __construct(
        private readonly NotificationService $notifications) {}

    /**
     * @param  array{status?: ?string, search?: ?string, organization_id?: ?int, per_page?: ?int}  $filters
     */
    public function paginate(array $filters = []): LengthAwarePaginator
    {
        $query = Tour::query()
            ->with(['organization:id,name,type', 'reviewer:id,name'])
            ->withCount(['slots', 'bookings'])
            ->when(! empty($filters['status']), fn (Builder $q) => $q->where('status', $filters['status']))
            ->when(! empty($filters['organization_id']), fn (Builder $q) => $q->where('organization_id', (int) $filters['organization_id']))
            ->when(! empty($filters['search']), function (Builder $q) use ($filters): void {
                $term = '%'.trim((string) $filters['search']).'%';

                $q->where(function (Builder $sub) use ($term): void {
                    $sub->where('title->ar', 'like', $term)
                        ->orWhere('title->en', 'like', $term)
                        ->orWhere('destination_city', 'like', $term);
                });
            })
            ->latest('submitted_at')
            ->latest('id');

        return $query->paginate(min(max((int) ($filters['per_page'] ?? 20), 1), 100));
    }

    public function find(int $tourId): Tour
    {
        return Tour::query()
            ->with([
                'organization:id,name,type,email',
                'reviewer:id,name',
                'slots' => fn ($query) => $query->orderBy('starts_at'),
                'itineraryDays',
                'pickupPoints',
                'inclusions',
            ])
            ->withCount(['bookings'])
            ->findOrFail($tourId);
    }

    public function approve(Tour $tour, User $actor): Tour
    {
        return $this->decide($tour, $actor, true, null);
    }

    public function reject(Tour $tour, User $actor, string $reason): Tour
    {
        $reason = trim($reason);

        if ($reason === '') {
            throw new BusinessRuleException('A rejection reason is required.');
        }

        return $this->decide($tour, $actor, false, $reason);
    }

    /**
     * Explicit publish endpoint. Approving is the normal path, but this allows
     * an operator to publish a previously approved/rejected draft deliberately.
     */
    public function publish(Tour $tour, User $actor): Tour
    {
        return DB::transaction(function () use ($tour, $actor): Tour {
            $locked = Tour::query()->lockForUpdate()->findOrFail($tour->getKey());

            if ($locked->status === Tour::STATUS_PUBLISHED) {
                return $locked->refresh();
            }

            if (! in_array($locked->status, [
                Tour::STATUS_IN_REVIEW,
                Tour::STATUS_REJECTED,
                Tour::STATUS_DOCUMENTS_REQUIRED,
            ], true)) {
                throw new BusinessRuleException('This tour cannot be published from its current status.');
            }

            $this->assertBookableSlot($locked);

            $locked->forceFill([
                'status' => Tour::STATUS_PUBLISHED,
                'published_at' => $locked->published_at ?? now(),
                'reviewed_by' => $actor->getKey(),
                'reviewed_at' => now(),
                'rejection_reason' => null,
            ])->save();

            $this->notifications->sendToOrganization(
                $locked->organization,
                'tour.published',
                'Tour published',
                'Your tour "'.($locked->title['en'] ?? $locked->title['ar'] ?? $locked->getKey()).'" is now live.',
                ['tour_id' => $locked->getKey()],
            );

            return $locked->refresh();
        });
    }

    public function unpublish(Tour $tour, User $actor): Tour
    {
        return DB::transaction(function () use ($tour): Tour {
            $locked = Tour::query()->lockForUpdate()->findOrFail($tour->getKey());

            if ($locked->status !== Tour::STATUS_PUBLISHED) {
                throw new BusinessRuleException('Only a published tour can be unpublished.');
            }

            $locked->forceFill([
                'status' => Tour::STATUS_DRAFT,
                'published_at' => null,
            ])->save();

            $this->notifications->sendToOrganization(
                $locked->organization,
                'tour.unpublished',
                'Tour unpublished',
                'Your tour "'.($locked->title['en'] ?? $locked->title['ar'] ?? $locked->getKey()).'" was unpublished by Traway.',
                ['tour_id' => $locked->getKey()],
            );

            return $locked->refresh();
        });
    }

    private function assertBookableSlot(Tour $tour): void
    {
        if (! $tour->slots()->bookable()->exists()) {
            throw new BusinessRuleException('A tour needs at least one future open slot with seats before it can be published.');
        }
    }

    private function decide(Tour $tour, User $actor, bool $approve, ?string $reason): Tour
    {
        return DB::transaction(function () use ($tour, $actor, $approve, $reason): Tour {
            $locked = Tour::query()->lockForUpdate()->findOrFail($tour->getKey());

            if ($locked->status !== Tour::STATUS_IN_REVIEW) {
                throw new BusinessRuleException('Only a tour awaiting review can be decided.');
            }

            if ($approve) {
                $this->assertBookableSlot($locked);
            }

            $locked->forceFill($approve ? [
                'status' => Tour::STATUS_PUBLISHED,
                'published_at' => now(),
                'reviewed_by' => $actor->getKey(),
                'reviewed_at' => now(),
                'rejection_reason' => null,
            ] : [
                'status' => Tour::STATUS_REJECTED,
                'reviewed_by' => $actor->getKey(),
                'reviewed_at' => now(),
                'rejection_reason' => $reason,
            ])->save();

            $this->notifications->sendToOrganization(
                $locked->organization,
                $approve ? 'tour.approved' : 'tour.rejected',
                $approve ? 'Tour approved' : 'Tour rejected',
                $approve
                    ? 'Your tour "'.($locked->title['en'] ?? $locked->title['ar'] ?? $locked->getKey()).'" was approved and published.'
                    : 'Your tour was rejected: '.$reason,
                ['tour_id' => $locked->getKey()],
            );

            return $locked->refresh();
        });
    }
}
