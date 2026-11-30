<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Employee\StoreEmployeeRequest;
use App\Http\Requests\Employee\UpdateEmployeeRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\EmployeeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EmployeeController extends Controller
{
    public function __construct(private readonly EmployeeService $employeeService)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $employees = $this->employeeService->list($request->user(), $request->only(['q', 'status', 'employee_role_id', 'per_page']));

        return UserResource::collection($employees)->response();
    }

    public function store(StoreEmployeeRequest $request): JsonResponse
    {
        $employee = $this->employeeService->create($request->user(), $request->validated());

        return response()->json([
            'message' => 'تم إنشاء الموظف وإرسال دعوة التفعيل على بريده.',
            'data' => new UserResource($employee->load('employeeRole')),
        ], 201);
    }

    public function show(Request $request, User $employee): JsonResponse
    {
        return response()->json([
            'data' => new UserResource($employee->load('employeeRole')),
        ]);
    }

    public function update(UpdateEmployeeRequest $request, User $employee): JsonResponse
    {
        $employee = $this->employeeService->update($request->user(), $employee, $request->validated());

        return response()->json([
            'message' => 'تم تحديث بيانات الموظف.',
            'data' => new UserResource($employee),
        ]);
    }

    public function suspend(Request $request, User $employee): JsonResponse
    {
        $this->employeeService->setStatus($request->user(), $employee, UserStatus::Suspended->value);

        return response()->json(['message' => 'تم إيقاف الموظف.']);
    }

    public function activate(Request $request, User $employee): JsonResponse
    {
        $this->employeeService->setStatus($request->user(), $employee, UserStatus::Active->value);

        return response()->json(['message' => 'تم تفعيل الموظف.']);
    }

    public function resendInvitation(Request $request, User $employee): JsonResponse
    {
        $this->employeeService->resendInvitation($request->user(), $employee);

        return response()->json(['message' => 'تم إرسال دعوة جديدة.']);
    }

    public function destroy(Request $request, User $employee): JsonResponse
    {
        $this->employeeService->delete($request->user(), $employee);

        return response()->json(['message' => 'تم حذف الموظف.']);
    }
}
