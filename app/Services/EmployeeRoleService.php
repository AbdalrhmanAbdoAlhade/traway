<?php

namespace App\Services;

use App\Enums\EmployeeRoleType;
use App\Models\EmployeeRole;
use App\Models\User;
use App\Support\Permissions;
use Illuminate\Validation\ValidationException;
use App\Enums\EmployeeRoleType;

class EmployeeRoleService
{
    public function listFor(User $user, ?string $type = null)
    {
        return EmployeeRole::query()
            ->where('partner_id', $user->partner_id)
            ->when($type, fn ($query) => $query->where('type', $type))
            ->withCount('users')
            ->orderBy('is_system', 'desc')
            ->orderBy('name->ar')
            ->get();
    }

    public function create(User $creator, array $data): User
    {
        $employee = DB::transaction(function () use ($creator, $data) {
            $role = EmployeeRole::findOrFail($data['employee_role_id']);
            $this->roleService->ensureOwnedBy($role, $creator);
            $this->ensureRoleTypeFits(
                $role,
                $creator->isAdmin()
                    ? EmployeeRoleType::Admin
                    : EmployeeRoleType::from($creator->partner->type->value)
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
            $this->ensureRoleTypeFits(
                $role,
                $employee->employee_type === EmployeeType::AdminStaff
                    ? EmployeeRoleType::Admin
                    : EmployeeRoleType::from($employee->partner->type->value)
            );
        }

        $employee->update($data);

        return $employee->fresh(['employeeRole', 'partner']);
    }

    private function ensureRoleTypeFits(EmployeeRole $role, EmployeeRoleType $expected): void
    {
        if ($role->type !== $expected) {
            throw ValidationException::withMessages([
                'employee_role_id' => ['نوع الدور لا يناسب هذا الموظف.'],
            ]);
        }
    }

    public function delete(EmployeeRole $role): void
    {
        $this->ensureEditable($role);

        if ($role->users()->exists()) {
            throw ValidationException::withMessages([
                'role' => [__('messages.role_has_members')],
            ]);
        }

        $role->delete();
    }

    public function ensureEditable(EmployeeRole $role): void
    {
        if ($role->is_system) {
            throw ValidationException::withMessages([
                'role' => [__('messages.system_role_locked')],
            ]);
        }
    }

    /**
     * Platform users choose the type, partners get their own partner type.
     */
    protected function resolveType(User $creator, ?string $requested): EmployeeRoleType
    {
        if ($creator->partner_id === null) {
            return EmployeeRoleType::from($requested ?? EmployeeRoleType::Admin->value);
        }

        return EmployeeRoleType::from($creator->partner->type->value);
    }

    /**
     * Every module in the matrix must belong to the role type.
     */
    protected function ensureModulesMatchType(EmployeeRoleType $type, array $permissions): void
    {
        $allowed = Permissions::modulesForContext($type->value);

        if ($permissions === [] || array_diff_key($permissions, $allowed) !== []) {
            throw ValidationException::withMessages([
                'permissions' => [__('validation.custom.permissions.invalid')],
            ]);
        }
    }

    /**
     * Ensure Arabic and English role names are unique
     * within the same partner and type.
     */
    protected function ensureUniqueNames(
        ?int $partnerId,
        EmployeeRoleType $type,
        array $names,
        ?int $ignoreRoleId = null
    ): void {
        foreach (['ar', 'en'] as $locale) {
            if (empty($names[$locale])) {
                continue;
            }

            $exists = EmployeeRole::query()
                ->where('partner_id', $partnerId)
                ->where('type', $type->value)
                ->where("name->{$locale}", $names[$locale])
                ->when($ignoreRoleId, fn ($query) => $query->where('id', '!=', $ignoreRoleId))
                ->exists();

            if ($exists) {
                throw ValidationException::withMessages([
                    "name.{$locale}" => [
                        __('validation.unique', [
                            'attribute' => __("attributes.role_name_{$locale}"),
                        ]),
                    ],
                ]);
            }
        }
    }

    /**
     * Ensure the role belongs to the same partner.
     */
    public function ensureOwnedBy(EmployeeRole $role, User $user): void
    {
        if ($role->partner_id !== $user->partner_id) {
            abort(403, __('messages.forbidden'));
        }
    }
}