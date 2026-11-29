<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\TourResource;
use App\Models\Tour;
use App\Services\Admin\TourReviewService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class TourController extends Controller
{
    public function __construct(private readonly TourReviewService $tours) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Tour::class);

        $validated = $request->validate([
            'status' => ['sometimes', Rule::in([
                Tour::STATUS_DRAFT,
                Tour::STATUS_IN_REVIEW,
                Tour::STATUS_PUBLISHED,
                Tour::STATUS_DOCUMENTS_REQUIRED,
                Tour::STATUS_REJECTED,
                Tour::STATUS_EXPIRED,
            ])],
            'search' => ['sometimes', 'string', 'max:100'],
            'organization_id' => ['sometimes', 'integer', 'exists:organizations,id'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        return TourResource::collection($this->tours->paginate($validated));
    }

    public function show(int $tour): TourResource
    {
        $model = $this->tours->find($tour);

        $this->authorize('view', $model);

        return new TourResource($model);
    }

    public function approve(Request $request, int $tour): TourResource
    {
        $model = $this->tours->find($tour);

        $this->authorize('review', $model);

        return new TourResource($this->tours->approve($model, $request->user()));
    }

    public function reject(Request $request, int $tour): TourResource
    {
        $model = $this->tours->find($tour);

        $this->authorize('review', $model);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:1000'],
        ]);

        return new TourResource($this->tours->reject($model, $request->user(), $validated['reason']));
    }

    public function publish(Request $request, int $tour): TourResource
    {
        $model = $this->tours->find($tour);

        $this->authorize('publish', $model);

        return new TourResource($this->tours->publish($model, $request->user()));
    }

    public function unpublish(Request $request, int $tour): JsonResponse
    {
        $model = $this->tours->find($tour);

        $this->authorize('publish', $model);

        $this->tours->unpublish($model, $request->user());

        return response()->json(null, 204);
    }
}
