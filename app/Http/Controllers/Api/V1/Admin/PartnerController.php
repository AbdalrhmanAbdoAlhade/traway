<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePartnerRequest;
use App\Http\Resources\OrganizationResource;
use App\Models\Organization;
use App\Services\Organization\OrganizationApplicationService;
use App\Services\Organization\OrganizationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

/**
 * Platform partner directory (design D08/D10).
 *
 * Approval of join requests stays in OrganizationApplicationController; this
 * controller covers the existing partner record: profile, commission override,
 * suspension and reinstatement. It never hard-deletes a partner.
 */
class PartnerController extends Controller
{
    public function __construct(
        private readonly OrganizationService $organizations,
        private readonly OrganizationApplicationService $applications) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Organization::class);

        $validated = $request->validate([
            'q' => ['sometimes', 'string', 'max:100'],
            'status' => ['sometimes', Rule::in([
                Organization::STATUS_PENDING,
                Organization::STATUS_ACTIVE,
                Organization::STATUS_SUSPENDED,
                Organization::STATUS_CLOSED,
            ])],
            'type' => ['sometimes', Rule::in(OrganizationService::CREATABLE_TYPES)],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        return OrganizationResource::collection(
            $this->organizations->listForPlatform($request->user(), [
                'search' => $validated['q'] ?? null,
                'status' => $validated['status'] ?? null,
                'type' => $validated['type'] ?? null,
                'per_page' => $validated['per_page'] ?? 20,
            ])
        );
    }

    public function store(StorePartnerRequest $request): JsonResponse
    {
        $this->authorize('create', Organization::class);

        $result = $this->applications->provision($request->user(), $request->validated());

        return (new JsonResponse([
            'message' => 'Partner created. Send the activation link to its owner.',
            'data' => [
                'organization' => new OrganizationResource($result['organization']),
                'activation_token' => $result['activation_token'],
                'activation_url' => rtrim((string) config('traway.frontend_url'), '/')
                    .'/partner/activate?token='.$result['activation_token'],
                'expires_at' => $result['application']->activation_expires_at?->toISOString(),
            ],
        ]))->setStatusCode(201);
    }

    public function show(Organization $organization): OrganizationResource
    {
        $this->authorize('view', $organization);

        return new OrganizationResource(
            $organization->load(['owner', 'serviceRecords', 'visaCountries'])
                ->loadCount('memberships as members_count')
        );
    }

    public function updateCommission(Request $request, Organization $organization): OrganizationResource
    {
        $this->authorize('update', $organization);

        $validated = $request->validate([
            'commission_rate_bp' => ['required', 'integer', 'min:0', 'max:10000'],
        ]);

        $updated = $this->organizations->updateCommission(
            $request->user(),
            $organization,
            (int) $validated['commission_rate_bp'],
        );

        return new OrganizationResource($updated);
    }

    public function updateServices(Request $request, Organization $organization): OrganizationResource
    {
        $this->authorize('update', $organization);

        $validated = $request->validate([
            'services' => ['present', 'array', 'max:3'],
            'services.*' => ['string', Rule::in(\App\Models\OrganizationService::ALL)],
        ]);

        $updated = $this->organizations->setServices($request->user(), $organization, $validated['services']);

        return new OrganizationResource($updated->load('owner')->loadCount('memberships as members_count'));
    }

    public function updateVisaCountries(Request $request, Organization $organization): OrganizationResource
    {
        $this->authorize('update', $organization);

        $validated = $request->validate([
            'country_ids' => ['present', 'array', 'max:250'],
            'country_ids.*' => ['integer', 'exists:countries,id'],
        ]);

        $updated = $this->organizations->setVisaCountries($request->user(), $organization, $validated['country_ids']);

        return new OrganizationResource($updated->load('owner')->loadCount('memberships as members_count'));
    }

    public function suspend(Request $request, Organization $organization): OrganizationResource
    {
        $this->authorize('suspend', $organization);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:1000'],
        ]);

        $suspended = $this->organizations->suspend(
            $request->user(),
            $organization,
            (string) $validated['reason'],
        );

        return new OrganizationResource($suspended);
    }

    public function reinstate(Request $request, Organization $organization): OrganizationResource
    {
        $this->authorize('reinstate', $organization);

        $reinstated = $this->organizations->reinstate($request->user(), $organization);

        return new OrganizationResource($reinstated);
    }
}
