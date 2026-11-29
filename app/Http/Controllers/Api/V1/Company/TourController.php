<?php

namespace App\Http\Controllers\Api\V1\Company;

use App\Http\Controllers\Controller;
use App\Models\Tour;
use App\Models\TourSlot;
use App\Services\Authorization\AuthorizationService;
use App\Services\Authorization\TenantResolver;
use App\Services\Company\TourService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TourController extends Controller
{
    public function __construct(
        private readonly TourService $tours,
        private readonly TenantResolver $tenants,
        private readonly AuthorizationService $authz,
    ) {}

    private function organizationId(Request $request): int
    {
        $organizationId = $this->tenants->organizationIdFor(
            $request->user()
        );

        abort_if(
            $organizationId === null,
            403,
            'No active organization is bound to this token.'
        );

        // Set the Spatie Teams context before any policy permission lookup.
        $this->authz->useTeam($organizationId);

        return (int) $organizationId;
    }

    private function findAuthorizedTour(
        Request $request,
        int $tourId,
        string $ability
    ): Tour {
        $organizationId = $this->organizationId($request);

        $tour = $this->tours->findForOrganization(
            $organizationId,
            $tourId
        );

        $this->authorize($ability, $tour);

        return $tour;
    }

    private function translationRules(
        bool $required,
        int $maxLength = 255
    ): array {
        return [
            $required ? 'required' : 'sometimes',
            'array:ar,en',
            'min:1',
            function ($attribute, $value, $fail) {
                if (! is_array($value)) {
                    return;
                }

                $hasTranslation = collect($value)->contains(
                    fn ($translation) => is_string($translation)
                        && trim($translation) !== ''
                );

                if (! $hasTranslation) {
                    $fail("The {$attribute} field must contain at least one non-empty translation.");
                }
            },
        ];
    }

    private function translationFieldRules(): array
    {
        return [
            'ar' => ['nullable', 'string', 'max:255'],
            'en' => ['nullable', 'string', 'max:255'],
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Tour listing and details
    |--------------------------------------------------------------------------
    */

    public function index(Request $request): JsonResponse
    {
        $organizationId = $this->organizationId($request);

        $this->authorize('viewAny', Tour::class);

        $validated = $request->validate([
            'status' => [
                'nullable',
                Rule::in([
                    Tour::STATUS_DRAFT,
                    Tour::STATUS_IN_REVIEW,
                    Tour::STATUS_PUBLISHED,
                    Tour::STATUS_DOCUMENTS_REQUIRED,
                    Tour::STATUS_REJECTED,
                    Tour::STATUS_EXPIRED,
                ]),
            ],
            'search' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        return response()->json(
            $this->tours->listForOrganization(
                $organizationId,
                $validated
            )
        );
    }

    public function show(Request $request, int $tour): JsonResponse
    {
        $tourModel = $this->findAuthorizedTour(
            $request,
            $tour,
            'view'
        );

        return response()->json([
            'data' => $tourModel,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Create and update
    |--------------------------------------------------------------------------
    */

    public function store(Request $request): JsonResponse
    {
        $organizationId = $this->organizationId($request);

        $this->authorize('create', Tour::class);

        $validated = $request->validate([
            'title' => $this->translationRules(true),
            'title.ar' => ['nullable', 'string', 'max:255'],
            'title.en' => ['nullable', 'string', 'max:255'],

            'description' => ['nullable', 'array:ar,en'],
            'description.ar' => ['nullable', 'string'],
            'description.en' => ['nullable', 'string'],

            'country_code' => [
                'nullable',
                'string',
                'size:2',
                Rule::exists('countries', 'code')
                    ->where(fn ($query) => $query->where('is_active', true)),
            ],

            'destination_city' => ['required', 'string', 'max:100'],
            'duration_minutes' => ['required', 'integer', 'min:1'],
            'group_size_max' => ['nullable', 'integer', 'min:1'],

            'price_cents' => ['required', 'integer', 'min:0'],
            'child_price_cents' => ['nullable', 'integer', 'min:0'],

            'cover_image' => ['nullable', 'string', 'max:2048'],
            'gallery' => ['nullable', 'array', 'max:30'],
            'gallery.*' => ['string', 'max:2048'],
        ]);

        $tour = $this->tours->create(
            $organizationId,
            $validated
        );

        return response()->json([
            'data' => $tour,
        ], 201);
    }

    public function update(
        Request $request,
        int $tour
    ): JsonResponse {
        $tourModel = $this->findAuthorizedTour(
            $request,
            $tour,
            'update'
        );

        $validated = $request->validate([
            'title' => $this->translationRules(false),
            'title.ar' => ['sometimes', 'nullable', 'string', 'max:255'],
            'title.en' => ['sometimes', 'nullable', 'string', 'max:255'],

            'description' => ['sometimes', 'nullable', 'array:ar,en'],
            'description.ar' => ['sometimes', 'nullable', 'string'],
            'description.en' => ['sometimes', 'nullable', 'string'],

            'country_code' => [
                'sometimes',
                'nullable',
                'string',
                'size:2',
                Rule::exists('countries', 'code')
                    ->where(fn ($query) => $query->where('is_active', true)),
            ],

            'destination_city' => ['sometimes', 'string', 'max:100'],
            'duration_minutes' => ['sometimes', 'integer', 'min:1'],
            'group_size_max' => ['sometimes', 'nullable', 'integer', 'min:1'],

            'price_cents' => ['sometimes', 'integer', 'min:0'],
            'child_price_cents' => ['sometimes', 'nullable', 'integer', 'min:0'],

            'cover_image' => ['sometimes', 'nullable', 'string', 'max:2048'],
            'gallery' => ['sometimes', 'nullable', 'array', 'max:30'],
            'gallery.*' => ['string', 'max:2048'],
        ]);

        return response()->json([
            'data' => $this->tours->update(
                $tourModel,
                $validated
            ),
        ]);
    }

    public function destroy(Request $request, int $tour): JsonResponse
    {
        $tourModel = $this->findAuthorizedTour(
            $request,
            $tour,
            'delete'
        );

        $this->tours->delete($tourModel);

        return response()->json(null, 204);
    }

    /*
    |--------------------------------------------------------------------------
    | Submit for review
    |--------------------------------------------------------------------------
    */

    public function submit(Request $request, int $tour): JsonResponse
    {
        $tourModel = $this->findAuthorizedTour(
            $request,
            $tour,
            'submit'
        );

        return response()->json([
            'data' => $this->tours->submitForReview($tourModel),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Itinerary
    |--------------------------------------------------------------------------
    */

    public function setItinerary(
        Request $request,
        int $tour
    ): JsonResponse {
        $tourModel = $this->findAuthorizedTour(
            $request,
            $tour,
            'update'
        );

        $validated = $request->validate([
            'days' => ['required', 'array', 'min:1', 'max:60'],

            'days.*.day_number' => [
                'nullable',
                'integer',
                'min:1',
                'distinct',
            ],

            'days.*.title' => [
                'required',
                'array:ar,en',
                'min:1',
            ],
            'days.*.title.ar' => ['nullable', 'string', 'max:255'],
            'days.*.title.en' => ['nullable', 'string', 'max:255'],

            'days.*.description' => [
                'nullable',
                'array:ar,en',
            ],
            'days.*.description.ar' => ['nullable', 'string'],
            'days.*.description.en' => ['nullable', 'string'],
        ]);

        foreach ($validated['days'] as $index => $day) {
            $hasTranslation = collect($day['title'])->contains(
                fn ($value) => is_string($value) && trim($value) !== ''
            );

            if (! $hasTranslation) {
                abort(422, 'Day '.($index + 1).' must have at least one non-empty title translation.');
            }
        }

        $tourModel = $this->tours->setItinerary(
            $tourModel,
            $validated['days']
        );

        return response()->json([
            'data' => $tourModel,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Inclusions
    |--------------------------------------------------------------------------
    */

    public function setInclusions(Request $request, int $tour): JsonResponse
    {
        $tourModel = $this->findAuthorizedTour($request, $tour, 'update');

        $validated = $request->validate([
            'items' => ['required', 'array', 'max:50'],
            'items.*.label' => ['required', 'array:ar,en', 'min:1'],
            'items.*.label.ar' => ['nullable', 'string', 'max:255'],
            'items.*.label.en' => ['nullable', 'string', 'max:255'],
            'items.*.is_included' => ['sometimes', 'boolean'],
            'items.*.sort_order' => ['sometimes', 'integer', 'min:0'],
        ]);

        foreach ($validated['items'] as $index => $item) {
            $hasTranslation = collect($item['label'])->contains(
                fn ($value) => is_string($value) && trim($value) !== ''
            );

            if (! $hasTranslation) {
                abort(422, 'Inclusion '.($index + 1).' must have at least one non-empty label translation.');
            }
        }

        return response()->json([
            'data' => $this->tours->setInclusions($tourModel, $validated['items']),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Slots (legacy route segment: departures)
    |--------------------------------------------------------------------------
    */

    public function storeDeparture(
        Request $request,
        int $tour
    ): JsonResponse {
        $tourModel = $this->findAuthorizedTour(
            $request,
            $tour,
            'manageSlots'
        );

        $validated = $request->validate([
            'starts_at' => ['required', 'date', 'after:now'],
            'capacity' => ['required', 'integer', 'min:1'],
            'status' => [
                'sometimes',
                Rule::in([
                    TourSlot::STATUS_OPEN,
                    TourSlot::STATUS_CLOSED,
                ]),
            ],
        ]);

        return response()->json([
            'data' => $this->tours->addSlot(
                $tourModel,
                $validated
            ),
        ], 201);
    }

    public function updateDeparture(
        Request $request,
        int $tour,
        int $departure
    ): JsonResponse {
        $tourModel = $this->findAuthorizedTour(
            $request,
            $tour,
            'manageSlots'
        );

        $slot = $this->tours->findSlot(
            $tourModel,
            $departure
        );

        $validated = $request->validate([
            'starts_at' => ['sometimes', 'date', 'after:now'],
            'capacity' => ['sometimes', 'integer', 'min:1'],
            'status' => [
                'sometimes',
                Rule::in([
                    TourSlot::STATUS_OPEN,
                    TourSlot::STATUS_CLOSED,
                    TourSlot::STATUS_CANCELLED,
                ]),
            ],
        ]);

        return response()->json([
            'data' => $this->tours->updateSlot(
                $tourModel,
                $slot->getKey(),
                $validated
            ),
        ]);
    }

    public function destroyDeparture(
        Request $request,
        int $tour,
        int $departure
    ): JsonResponse {
        $tourModel = $this->findAuthorizedTour(
            $request,
            $tour,
            'manageSlots'
        );

        $this->tours->deleteSlot(
            $tourModel,
            $departure
        );

        return response()->json(null, 204);
    }

    /*
    |--------------------------------------------------------------------------
    | Pickup points
    |--------------------------------------------------------------------------
    */

    public function storePickupPoint(Request $request, int $tour): JsonResponse
    {
        $tourModel = $this->findAuthorizedTour($request, $tour, 'update');

        $validated = $this->validatePickupPoint($request, true);

        return response()->json([
            'data' => $this->tours->addPickupPoint($tourModel, $validated),
        ], 201);
    }

    public function updatePickupPoint(Request $request, int $tour, int $pickupPoint): JsonResponse
    {
        $tourModel = $this->findAuthorizedTour($request, $tour, 'update');

        $validated = $this->validatePickupPoint($request, false);

        return response()->json([
            'data' => $this->tours->updatePickupPoint($tourModel, $pickupPoint, $validated),
        ]);
    }

    public function destroyPickupPoint(Request $request, int $tour, int $pickupPoint): JsonResponse
    {
        $tourModel = $this->findAuthorizedTour($request, $tour, 'update');

        $this->tours->deletePickupPoint($tourModel, $pickupPoint);

        return response()->json(null, 204);
    }

    public function storeMedia(Request $request, int $tour): JsonResponse
    {
        $tourModel = $this->findAuthorizedTour($request, $tour, 'update');

        $validated = $request->validate([
            'images' => ['required', 'array', 'min:1', 'max:10'],
            'images.*' => [
                'file',
                'max:'.(int) config('traway.uploads.max_kb', 10240),
                'mimes:'.implode(',', (array) config('traway.uploads.image_mimes', ['jpg', 'jpeg', 'png', 'webp'])),
            ],
        ]);

        return response()->json([
            'data' => $this->tours->addMedia($tourModel, $validated['images']),
        ], 201);
    }

    /**
     * @return array<string, mixed>
     */
    private function validatePickupPoint(Request $request, bool $creating): array
    {
        $required = $creating ? 'required' : 'sometimes';

        return $request->validate([
            'name' => [$required, 'array:ar,en'],
            'name.ar' => ['nullable', 'string', 'max:255'],
            'name.en' => ['nullable', 'string', 'max:255'],
            'latitude' => ['sometimes', 'nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['sometimes', 'nullable', 'numeric', 'between:-180,180'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
        ]);
    }
}
