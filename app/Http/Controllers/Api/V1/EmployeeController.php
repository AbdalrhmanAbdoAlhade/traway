<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Employee\StoreEmployeeRequest;
use App\Http\Requests\Employee\UpdateEmployeeRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\EmployeeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Partner-side employees (company_owner / hotel_owner).
 * Reuses EmployeeService — scoped by partner_id automatically.
 */
class EmployeeController extends Controller
{
    public function __construct(private readonly EmployeeService $employeeService)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $employees = $this->employeeService->list(
            $request->user(),
            $request->only(['q', 'status', 'employee_role_id', 'per_page'])
        );

        return UserResource::collection($employees)->response();
    }

    public function store(StoreEmployeeRequest $request): JsonResponse
    {
        $employee = $this->employeeService->create($request->user(), $request->validated());

        return response()->json([
            'message' => __('messages.employee_created'),
            'data' => new UserResource($employee->load('employeeRole')),
        ], 201);
    }

    public function show(Request $request, User $employee): JsonResponse
    {
        $this->employeeService->ensureSameScope($request->user(), $employee);

        return response()->json([
            'data' => new UserResource($employee->load('employeeRole')),
        ]);
    }

    public function update(UpdateEmployeeRequest $request, User $employee): JsonResponse
    {
        $employee = $this->employeeService->update($request->user(), $employee, $request->validated());

        return response()->json([
            'message' => __('messages.employee_updated'),
            'data' => new UserResource($employee->load('employeeRole')),
        ]);
    }

    public function suspend(Request $request, User $employee): JsonResponse
    {
        $this->employeeService->setStatus($request->user(), $employee, UserStatus::Suspended->value);

        return response()->json(['message' => __('messages.employee_suspended')]);
    }

    public function activate(Request $request, User $employee): JsonResponse
    {
        $this->employeeService->setStatus($request->user(), $employee, UserStatus::Active->value);

        return response()->json(['message' => __('messages.employee_activated')]);
    }

    public function resendInvitation(Request $request, User $employee): JsonResponse
    {
        $this->employeeService->resendInvitation($request->user(), $employee);

        return response()->json(['message' => __('messages.invitation_resent')]);
    }

    public function destroy(Request $request, User $employee): JsonResponse
    {
        $this->employeeService->delete($request->user(), $employee);

        return response()->json(['message' => __('messages.employee_deleted')]);
    }
}
