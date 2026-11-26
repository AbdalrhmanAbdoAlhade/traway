<?php

namespace App\Http\Controllers\Api\V1\Company;

use App\Http\Controllers\Controller;
use App\Http\Resources\MembershipResource;
use App\Models\Membership;
use App\Models\Organization;
use App\Services\Authorization\AuthorizationService;
use App\Services\Authorization\TenantResolver;
use App\Services\Organization\MembershipService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TeamController extends Controller
{
    public function __construct(
        private readonly MembershipService $memberships,
        private readonly TenantResolver $tenants,
        private readonly AuthorizationService $authz,
    ) {}

    private function organization(Request $request): Organization
    {
        $organizationId = $this->tenants->organizationIdFor($request->user());

        abort_if(
            $organizationId === null,
            403,
            'No active organization is bound to this token.'
        );

        $this->authz->useTeam($organizationId);

        return Organization::query()->findOrFail($organizationId);
    }

    private function scoped(
        Organization $organization,
        Membership $membership
    ): Membership {
        abort_unless(
            (int) $membership->organization_id === (int) $organization->getKey()
                && in_array($membership->status, [
                    Membership::STATUS_ACTIVE,
                    Membership::STATUS_SUSPENDED,
                ], true),
            404
        );

        return $membership;
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $organization = $this->organization($request);

        $validated = $request->validate([
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $members = $this->memberships->paginateMembers(
            $request->user(),
            $organization,
            (int) ($validated['per_page'] ?? 20)
        );

        return MembershipResource::collection($members);
    }

    public function show(Request $request, Membership $membership): MembershipResource
    {
        $organization = $this->organization($request);
        $membership = $this->scoped($organization, $membership);

        return new MembershipResource(
            $this->memberships->viewMember($request->user(), $membership)
        );
    }

    public function suspend(Request $request, Membership $membership): JsonResponse
    {
        $organization = $this->organization($request);
        $membership = $this->scoped($organization, $membership);

        $this->memberships->suspend($request->user(), $membership);

        return response()->json([
            'message' => 'Member suspended successfully.',
        ]);
    }

    public function reinstate(Request $request, Membership $membership): JsonResponse
    {
        $organization = $this->organization($request);
        $membership = $this->scoped($organization, $membership);

        $this->memberships->reinstate($request->user(), $membership);

        return response()->json([
            'message' => 'Member reinstated successfully.',
        ]);
    }

    public function remove(Request $request, Membership $membership): JsonResponse
    {
        $organization = $this->organization($request);
        $membership = $this->scoped($organization, $membership);

        $this->memberships->remove($request->user(), $membership);

        return response()->json([
            'message' => 'Member removed successfully.',
        ]);
    }
}
