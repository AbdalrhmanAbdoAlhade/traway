<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\ReviewResource;
use App\Models\Hotel;
use App\Models\Review;
use App\Models\Tour;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ReviewController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'status' => ['sometimes', Rule::in([Review::STATUS_PENDING, Review::STATUS_PUBLISHED, Review::STATUS_REJECTED])],
            'reviewable_type' => ['sometimes', 'in:tour,hotel'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $query = Review::query()->with('user:id,name')->latest('id');

        if (! empty($validated['status'])) {
            $query->where('status', $validated['status']);
        }

        if (! empty($validated['reviewable_type'])) {
            $query->where('reviewable_type', $validated['reviewable_type']);
        }

        return ReviewResource::collection($query->paginate($validated['per_page'] ?? 20));
    }

    public function publish(Request $request, Review $review): ReviewResource
    {
        return DB::transaction(function () use ($review) {
            $review->forceFill([
                'status' => Review::STATUS_PUBLISHED,
                'published_at' => now(),
                'moderation_note' => null,
            ])->save();

            $this->recalculate($review);

            return new ReviewResource($review->refresh());
        });
    }

    public function reject(Request $request, Review $review): ReviewResource
    {
        $validated = $request->validate([
            'note' => ['required', 'string', 'min:3', 'max:1000'],
        ]);

        $wasPublished = $review->status === Review::STATUS_PUBLISHED;

        $review->forceFill([
            'status' => Review::STATUS_REJECTED,
            'moderation_note' => $validated['note'],
            'published_at' => null,
        ])->save();

        if ($wasPublished) {
            $this->recalculate($review);
        }

        return new ReviewResource($review->refresh());
    }

    public function destroy(Request $request, Review $review): JsonResponse
    {
        $wasPublished = $review->status === Review::STATUS_PUBLISHED;

        $review->delete();

        if ($wasPublished) {
            $this->recalculate($review);
        }

        return response()->json(['message' => 'Review deleted.']);
    }

    private function recalculate(Review $review): void
    {
        $class = $review->reviewable_type === 'tour' ? Tour::class : Hotel::class;

        $stats = Review::query()
            ->where('reviewable_type', $review->reviewable_type)
            ->where('reviewable_id', $review->reviewable_id)
            ->where('status', Review::STATUS_PUBLISHED)
            ->selectRaw('COUNT(*) as count, COALESCE(AVG(rating), 0) as avg')
            ->first();

        $class::query()->whereKey($review->reviewable_id)->update([
            'rating_avg' => round((float) $stats->avg, 2),
            'rating_count' => (int) $stats->count,
        ]);
    }
}
