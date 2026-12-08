<?php

namespace App\Services;

use App\Enums\EmployeeRoleType;
use App\Enums\EmployeeType;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\EmployeeRole;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EmployeeService
{
    public function __construct(
        private readonly AccountActivationService $activationService,
        private readonly EmployeeRoleService $roleService,
    ) {
    }

    public function list(User $owner, array $filters = []): LengthAwarePaginator
    {
        return User::query()
            ->where('role', UserRole::Employee)
            ->where('employee_type', $owner->isAdmin() ? EmployeeType::AdminStaff : EmployeeType::PartnerStaff)
            ->when(! $owner->isAdmin(), fn ($q) => $q->where('partner_id', $owner->partner_id))
            ->with('employeeRole')
            ->when($filters['q'] ?? null, fn ($q, $search) => $q->where(
                fn ($qq) => $qq->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%")
            ))
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['employee_role_id'] ?? null, fn ($q, $roleId) => $q->where('employee_role_id', $roleId))
            ->latest()
            ->paginate($filters['per_page'] ?? 15);
    }

    public function create(User $creator, array $data): User
    {
        $employee = DB::transaction(function () use ($creator, $data) {
            $role = EmployeeRole::findOrFail($data['employee_role_id']);
            $this->roleService->ensureOwnedBy($role, $creator);

            // نتأكد إن نوع الدور يناسب نوع الموظف اللي هيتبنى
            $this->roleService->ensureRoleTypeFits(
                $role,
                $creator->isAdmin()
                    ? EmployeeRoleType::AdminStaff
                    : EmployeeRoleType::PartnerStaff
            );

            return User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'role' => UserRole::Employee,
                'employee_type' => $creator->isAdmin() ? EmployeeType::AdminStaff : EmployeeType::PartnerStaff,
                'employee_role_id' => $role->id,
                'partner_id' => $creator->isAdmin() ? null : $creator->partner_id,
                'permissions' => $data['permissions'] ?? null, // null = يرث صلاحيات الدور
                'status' => UserStatus::Pending,
            ]);
        });

        $this->activationService->sendInvitation($employee);

        return $employee;
    }

    public function update(User $actor, User $employee, array $data): User
    {
        $this->ensureSameScope($actor, $employee);

        if (isset($data['employee_role_id'])) {
            $role = EmployeeRole::findOrFail($data['employee_role_id']);
            $this->roleService->ensureOwnedBy($role, $actor);

            // نتأكد إن نوع الدور يناسب نوع الموظف الموجود
            $this->roleService->ensureRoleTypeFits(
                $role,
                $employee->employee_type === EmployeeType::AdminStaff
                    ? EmployeeRoleType::AdminStaff
                    : EmployeeRoleType::PartnerStaff
            );
        }

        $employee->update($data);

        return $employee->fresh(['employeeRole', 'partner']);
    }

    public function setStatus(User $actor, User $employee, string $status): User
    {
        $this->ensureSameScope($actor, $employee);

        $employee->forceFill(['status' => $status])->save();

        return $employee;
    }

    public function resendInvitation(User $actor, User $employee): void
    {
        $this->ensureSameScope($actor, $employee);

        if ($employee->status !== UserStatus::Pending) {
            throw ValidationException::withMessages([
                'employee' => ['هذا الموظف فعّل حسابه بالفعل.'],
            ]);
        }

        $this->activationService->sendInvitation($employee); // بيلغي التوكن القديم ويبعت جديد
    }

    public function delete(User $actor, User $employee): void
    {
        $this->ensureSameScope($actor, $employee);

        $employee->delete(); // SoftDeletes
    }

public function ensureSameScope(User $actor, User $employee): void    {
        $employee->loadMissing('employeeRole');

        if ($actor->isAdmin()) {
            if ($employee->employee_type !== EmployeeType::AdminStaff) {
                abort(403, 'غير مصرح لك بإدارة هذا الموظف.');
            }

            return;
        }

        if ($employee->partner_id !== $actor->partner_id) {
            abort(403, 'هذا الموظف غير تابع لجهتك.');
        }
    }
}
