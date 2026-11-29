<?php

namespace App\Http\Controllers\Api\V1\Organization;

use App\Http\Controllers\Controller;
use App\Http\Requests\OrganizationApplication\ReviewApplicationRequest;
use App\Http\Requests\OrganizationApplication\StoreOrganizationApplicationRequest;
use App\Http\Resources\OrganizationApplicationResource;
use App\Models\OrganizationApplication;
use App\Services\Organization\OrganizationApplicationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class OrganizationApplicationController extends Controller
{
    public function __construct(
        private readonly OrganizationApplicationService $applicationService,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', OrganizationApplication::class);

        $applications = $this->applicationService->list(
            $request->user(),
            $request->query('status'),
            $request->query('type'),
            (int) $request->integer('per_page', 20),
        );

        return OrganizationApplicationResource::collection($applications);
    }

    public function store(StoreOrganizationApplicationRequest $request): JsonResponse
    {
        $application = $this->applicationService->submit($request->validated());

        return (new OrganizationApplicationResource($application))
            ->response()
            ->setStatusCode(201);
    }

    public function show(OrganizationApplication $application): OrganizationApplicationResource
    {
        $this->authorize('view', $application);

        return new OrganizationApplicationResource($application->load('applicant', 'reviewer'));
    }

    public function approve(ReviewApplicationRequest $request, OrganizationApplication $application): JsonResponse
    {
        $this->authorize('review', $application);

        $result = $this->applicationService->approve($request->user(), $application);

        return new JsonResponse([
            'message' => 'Application approved. Send the activation link to the applicant.',
            'data' => [
                'organization_id' => $result['organization']->getKey(),
                'activation_token' => $result['activation_token'],
                'activation_url' => rtrim((string) config('traway.frontend_url'), '/')
                    .'/partner/activate?token='.$result['activation_token'],
                'expires_at' => $application->refresh()->activation_expires_at?->toISOString(),
            ],
        ]);
    }

    public function reject(ReviewApplicationRequest $request, OrganizationApplication $application): JsonResponse
    {
        $this->authorize('review', $application);

        $this->applicationService->reject(
            $request->user(),
            $application,
            (string) $request->validated('rejection_reason')
        );

        return new JsonResponse(['message' => 'Application rejected.']);
    }

    /**
     * Public activation of an approved application. Creates the owner account
     * when the contact email has no account yet and activates the organization.
     */
    public function activate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string', 'size:64'],
            'name' => ['nullable', 'string', 'max:255'],
            'password' => ['nullable', 'string', 'min:8', 'max:255'],
        ]);

        $membership = $this->applicationService->activate(
            $validated['token'],
            array_filter([
                'name' => $validated['name'] ?? null,
                'password' => $validated['password'] ?? null,
            ], fn ($value) => $value !== null),
        );

        return new JsonResponse([
            'message' => 'Organization activated. You can now sign in.',
            'data' => [
                'organization_id' => $membership->organization_id,
                'user_id' => $membership->user_id,
            ],
        ]);
    }
}
