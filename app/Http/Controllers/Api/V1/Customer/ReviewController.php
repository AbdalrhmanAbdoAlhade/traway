<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Booking\StoreReviewRequest;
use App\Http\Resources\ReviewResource;
use App\Models\Booking;
use App\Models\Hotel;
use App\Models\Review;
use App\Models\Tour;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ReviewController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'reviewable_type' => ['required', 'in:tour,hotel'],
            'reviewable_id' => ['required', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        return ReviewResource::collection(
            Review::query()
                ->where('reviewable_type', $validated['reviewable_type'])
                ->where('reviewable_id', (int) $validated['reviewable_id'])
                ->where('status', Review::STATUS_PUBLISHED)
                ->with('user:id,name')
                ->latest('id')
                ->paginate($validated['per_page'] ?? 20)
        );
    }

    public function mine(Request $request): AnonymousResourceCollection
    {
        return ReviewResource::collection(
            Review::query()->where('user_id', $request->user()->getKey())->latest('id')->paginate(20)
        );
    }

    /**
     * Reviews are moderated: a new review is `pending` until staff publish it.
     */
    public function store(StoreReviewRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $booking = Booking::query()
            ->where('user_id', $request->user()->getKey())
            ->findOrFail((int) $validated['booking_id']);

        if (! in_array($booking->status, [Booking::STATUS_CONFIRMED, Booking::STATUS_COMPLETED], true)) {
            abort(422, 'Only a confirmed or completed booking can be reviewed.');
        }

        $class = $validated['reviewable_type'] === 'tour' ? Tour::class : Hotel::class;

        if ($booking->service !== $validated['reviewable_type']) {
            abort(422, 'The review does not match the booked service.');
        }

        // A review must target the exact property/departure the customer booked,
        // never another item of the same type.
        $booking->loadMissing('tour');

        $reviewableId = (int) $validated['reviewable_id'];

        $belongsToBooking = $validated['reviewable_type'] === 'hotel'
            ? (int) $booking->hotel_id === $reviewableId
            : (int) ($booking->tour?->tour_id) === $reviewableId;

        if (! $belongsToBooking) {
            abort(422, 'You can only review the item you actually booked.');
        }

        $class::query()->findOrFail($reviewableId);

        if (Review::query()->where('booking_id', $booking->getKey())->exists()) {
            abort(422, 'This booking has already been reviewed.');
        }

        $existing = Review::query()
            ->where('user_id', $request->user()->getKey())
            ->where('reviewable_type', $validated['reviewable_type'])
            ->where('reviewable_id', $reviewableId)
            ->exists();

        if ($existing) {
            abort(422, 'You have already reviewed this item.');
        }

        $review = Review::create([
            'user_id' => $request->user()->getKey(),
            'reviewable_type' => $validated['reviewable_type'],
            'reviewable_id' => $reviewableId,
            'booking_id' => $booking->getKey(),
            'rating' => (int) $validated['rating'],
            'title' => $validated['title'] ?? null,
            'comment' => $validated['comment'] ?? null,
            'status' => Review::STATUS_PENDING,
        ]);

        return (new ReviewResource($review))->response()->setStatusCode(201);
    }
}
