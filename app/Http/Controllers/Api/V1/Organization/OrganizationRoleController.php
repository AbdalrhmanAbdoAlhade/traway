<?php

namespace App\Http\Controllers\Api\V1\Organization;

use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Organization\StoreRoleRequest;
use App\Http\Requests\Organization\UpdateRoleRequest;
use App\Http\Resources\RoleResource;
use App\Models\Organization;
use App\Models\Role;
use App\Services\Authorization\TenantResolver;
use App\Services\Organization\OrganizationRoleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class OrganizationRoleController extends Controller
{
    public function __construct(
        private readonly OrganizationRoleService $roles,
        private readonly TenantResolver $tenants,
    ) {}

    public function index(Request $request, Organization $organization): AnonymousResourceCollection
    {
        $this->assertTenant($request, $organization);

        return RoleResource::collection($this->roles->list($organization, $request->user()));
    }

    public function templates(Request $request, Organization $organization): AnonymousResourceCollection
    {
        $this->assertTenant($request, $organization);

        return RoleResource::collection($this->roles->templates($organization, $request->user()));
    }

    public function show(Request $request, Organization $organization, Role $role): RoleResource
    {
        $this->assertTenant($request, $organization);

        return new RoleResource($this->roles->list($organization, $request->user())->firstWhere('id', $role->id) ?? abort(404));
    }

    public function store(StoreRoleRequest $request, Organization $organization): JsonResponse
    {
        $this->assertTenant($request, $organization);

        $role = $this->roles->create($organization, $request->user(), $request->validated());

        return (new RoleResource($role))->response()->setStatusCode(201);
    }

    public function update(UpdateRoleRequest $request, Organization $organization, Role $role): RoleResource
    {
        $this->assertTenant($request, $organization);

        return new RoleResource($this->roles->update($organization, $role, $request->user(), $request->validated()));
    }

    public function syncPermissions(
        Request $request,
        Organization $organization,
        Role $role,
    ): RoleResource {
        $this->assertTenant($request, $organization);

        $validated = $request->validate([
            'permissions' => ['required', 'array', 'min:1'],
            'permissions.*' => ['string', 'max:100'],
        ]);

        return new RoleResource(
            $this->roles->syncPermissions($organization, $role, $request->user(), $validated['permissions'])
        );
    }

    public function destroy(Request $request, Organization $organization, Role $role): JsonResponse
    {
        $this->assertTenant($request, $organization);

        try {
            $this->roles->delete($organization, $role, $request->user());
        } catch (BusinessRuleException $e) {
            if (str_contains($e->getMessage(), 'assigned to members')) {
                abort(409, $e->getMessage());
            }

            throw $e;
        }

        return response()->json(['message' => 'Role deleted successfully.']);
    }

    private function assertTenant(Request $request, Organization $organization): void
    {
        $membership = $this->tenants->membershipFor($request->user());

        abort_unless(
            $membership !== null && (int) $membership->organization_id === (int) $organization->getKey(),
            403
        );
    }
}
