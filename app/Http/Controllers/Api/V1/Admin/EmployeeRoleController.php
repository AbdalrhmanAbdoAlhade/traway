<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Employee\StoreEmployeeRoleRequest;
use App\Http\Requests\Employee\UpdateEmployeeRoleRequest;
use App\Http\Resources\EmployeeRoleResource;
use App\Models\EmployeeRole;
use App\Services\EmployeeRoleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Enums\EmployeeRoleType;
use Illuminate\Validation\Rule;

class EmployeeRoleController extends Controller
{
    public function __construct(
        private readonly EmployeeRoleService $roleService
    ) {
    }

      public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'type' => ['nullable', Rule::enum(EmployeeRoleType::class)],
        ]);

        return response()->json([
            'data' => EmployeeRoleResource::collection(
                $this->roleService->listFor(
                    $request->user(),
                    $filters['type'] ?? null,
                    true
                )
            ),
        ]);
    }

    public function store(StoreEmployeeRoleRequest $request): JsonResponse
    {
        $employeeRole = $this->roleService->create(
            $request->user(),
            $request->validated()
        );

        return response()->json([
            'message' => __('messages.role_created'),
            'data' => new EmployeeRoleResource($employeeRole),
        ], 201);
    }

    public function show(
        Request $request,
        EmployeeRole $employeeRole
    ): JsonResponse {
        $this->roleService->ensureOwnedBy(
            $employeeRole,
            $request->user()
        );

        return response()->json([
            'data' => new EmployeeRoleResource(
                $employeeRole->loadCount('users')
            ),
        ]);
    }

    public function update(
        UpdateEmployeeRoleRequest $request,
        EmployeeRole $employeeRole
    ): JsonResponse {
        $this->roleService->ensureOwnedBy(
            $employeeRole,
            $request->user()
        );

        $employeeRole = $this->roleService->update(
            $employeeRole,
            $request->validated()
        );

        return response()->json([
            'message' => __('messages.role_updated'),
            'data' => new EmployeeRoleResource($employeeRole),
        ]);
    }

    public function destroy(
        Request $request,
        EmployeeRole $employeeRole
    ): JsonResponse {
        $this->roleService->ensureOwnedBy(
            $employeeRole,
            $request->user()
        );

        $this->roleService->delete($employeeRole);

        return response()->json([
            'message' => __('messages.role_deleted'),
        ]);
    }
}
