<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AssignRolePermissionsRequest;
use App\Http\Requests\Admin\StoreRoleRequest;
use App\Http\Requests\Admin\UpdateRoleRequest;
use App\Http\Resources\RoleResource;
use App\Models\Role;
use App\Services\Admin\RolePermissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class RoleController extends Controller
{
    public function __construct(private readonly RolePermissionService $roles) {}

    public function index(): AnonymousResourceCollection
    {
        return RoleResource::collection($this->roles->platformRoles());
    }

    public function show(Role $role): RoleResource
    {
        return new RoleResource($role->load('permissions'));
    }

    public function store(StoreRoleRequest $request): JsonResponse
    {
        $role = $this->roles->createRole($request->validated(), $request->user());

        return (new RoleResource($role))->response()->setStatusCode(201);
    }

    public function update(UpdateRoleRequest $request, Role $role): RoleResource
    {
        return new RoleResource($this->roles->updateRole($role, $request->validated(), $request->user()));
    }

    public function syncPermissions(AssignRolePermissionsRequest $request, Role $role): RoleResource
    {
        $this->roles->updateRole($role, ['permissions' => $request->validated('permissions')], $request->user());

        return new RoleResource($role->refresh()->load('permissions'));
    }

    public function destroy(Request $request, Role $role): JsonResponse
    {
        $this->roles->deleteRole($role, $request->user());

        return response()->json(['message' => 'Role deleted.']);
    }
}
