<?php

namespace App\Services;

use App\Enums\EmployeeRoleType;
use App\Enums\EmployeeType;
use App\Models\EmployeeRole;
use App\Models\User;
use App\Support\Permissions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\UnauthorizedException;
use Illuminate\Validation\ValidationException;

class EmployeeRoleService
{
    // ============ قراءة ============

    public function listFor(
        User $user,
        ?EmployeeRoleType $type = null,
        bool $withEmployees = false
    ) {
        $query = EmployeeRole::query()
            ->withCount('users')
            ->when($withEmployees, fn ($q) => $q->with([
                'users' => fn ($users) => $users
                    ->select('id', 'employee_role_id', 'name')
                    ->orderBy('id')
                    ->limit(5),
            ]))
            ->when(
                $type,
                fn ($q) => $q->where('type', $type->value)
            )
            ->orderBy('is_system', 'desc')
            ->orderBy('name->ar');

        $this->applyVisibilityScope($query, $user);

        return $query->get();
    }

    /** نطاق الرؤية حسب نوع المستخدم */
    protected function applyVisibilityScope(Builder $query, User $user): void
    {
        // الأدمن أو موظف الأدمن: يشوف أدوار جهة الإدارة فقط
        if ($user->isAdmin() || $user->isAdminStaff()) {
            $query->whereIn('type', [
                EmployeeRoleType::Admin->value,
                EmployeeRoleType::AdminStaff->value,
            ]);
            return;
        }

        // صاحب الحساب أو موظف الشريك: يشوف أدوار شركته فقط
        if ($user->isOwner() || $user->isPartnerStaff()) {
            $query->where('partner_id', $user->partner_id)
                ->whereIn('type', [
                    EmployeeRoleType::Partner->value,
                    EmployeeRoleType::PartnerStaff->value,
                ]);
            return;
        }

        // أي حد تاني: مفيش حاجة
        $query->whereRaw('1 = 0');
    }

    // ============ إنشاء دور ============

    public function create(User $creator, array $data): EmployeeRole
    {
        $type = $this->resolveType($creator, $data['type'] ?? null);

        $this->ensureCanCreateType($creator, $type);

        $partnerId = $type->isPartnerSide() ? $creator->partner_id : null;
        $partnerType = $type->isPartnerSide() && $creator->partner
            ? $creator->partner->type->value
            : null;

        $names = $data['name'];
        $permissions = $data['permissions'] ?? [];

        $this->ensureModulesMatchType($type, $permissions, $partnerType);
        $this->ensureUniqueNames($partnerId, $type, $names);

        return DB::transaction(function () use ($creator, $type, $partnerId, $names, $permissions) {
            return EmployeeRole::create([
                'partner_id'  => $partnerId,
                'type'        => $type->value,
                'name'        => $names,
                'permissions' => $permissions,
                'is_system'   => false,
                'created_by'  => $creator->id,
            ]);
        });
    }

    // ============ تعديل دور ============

    public function update(EmployeeRole $role, array $data): EmployeeRole
    {
        $this->ensureEditable($role);

        // منع تغيير type / partner_id / is_system بعد الإنشاء
        unset($data['type'], $data['partner_id'], $data['is_system']);

        if (array_key_exists('name', $data)) {
            $names = $data['name'];
            $this->ensureUniqueNames(
                $role->partner_id,
                $role->type,
                $names,
                $role->id
            );
            $data['name'] = $names;
        }

        if (array_key_exists('permissions', $data)) {
            $partnerType = $role->type->isPartnerSide() && $role->partner
                ? $role->partner->type->value
                : null;
            $this->ensureModulesMatchType($role->type, $data['permissions'], $partnerType);
        }

        $role->update($data);

        return $role->fresh()->loadCount('users');
    }

    // ============ حذف دور ============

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

    // ============ ملكية / صلاحيات ============

    public function ensureOwnedBy(EmployeeRole $role, User $user): void
    {
        if (! $this->canManage($role, $user)) {
            abort(403, __('messages.forbidden'));
        }
    }

    protected function canManage(EmployeeRole $role, User $user): bool
    {
        if ($user->isAdmin() || $user->isAdminStaff()) {
            return $role->partner_id === null
                && in_array($role->type, [
                    EmployeeRoleType::Admin,
                    EmployeeRoleType::AdminStaff,
                ], true);
        }

        if ($user->isOwner()) {
            return $role->partner_id === $user->partner_id
                && in_array($role->type, [
                    EmployeeRoleType::Partner,
                    EmployeeRoleType::PartnerStaff,
                ], true);
        }

        return false;
    }

    protected function ensureCanCreateType(User $creator, EmployeeRoleType $type): void
    {
        $allowed = match (true) {
            $creator->isAdmin(),
            $creator->isAdminStaff() => $type->isAdminSide(),
            $creator->isOwner()       => $type->isPartnerSide(),
            default                  => false,
        };

        if (! $allowed) {
            throw new UnauthorizedException(
                'You are not allowed to create this role type.'
            );
        }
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
            // الأدمن أو موظف الأدمن: يختار بين admin / admin_staff
            return EmployeeRoleType::from(
                $requested ?? EmployeeRoleType::AdminStaff->value
            );
        }

        // صاحب الحساب: يختار بين partner / partner_staff
        return EmployeeRoleType::from(
            $requested ?? EmployeeRoleType::PartnerStaff->value
        );
    }

    /**
     * كل الموديولات في المصفوفة لازم تكون مسموح بها لنوع الدور ده.
     *
     * @param  EmployeeRoleType  $type  نوع الدور
     * @param  array  $permissions  مصفوفة الصلاحيات القادمة من الطلب
     * @param  string|null  $partnerType  نوع الشريك (tourism_company|hotel) لو الدور partner-side
     */
    protected function ensureModulesMatchType(
        EmployeeRoleType $type,
        array $permissions,
        ?string $partnerType = null
    ): void {
        $allowed = Permissions::modulesForRoleType($type, $partnerType);

        if ($permissions === [] || array_diff_key($permissions, $allowed) !== []) {
            throw ValidationException::withMessages([
                'permissions' => [__('validation.custom.permissions.invalid')],
            ]);
        }
    }

    /**
     * أسماء الدور (ar/en) لازم تكون متفردة جوه نفس الشريك + نفس النوع.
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
                ->when(
                    $ignoreRoleId,
                    fn ($q) => $q->where('id', '!=', $ignoreRoleId)
                )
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
     * يتأكد إن نوع الدور يناسب الموظف (للاستخدام من EmployeeService).
     */
    public function ensureRoleTypeFits(EmployeeRole $role, EmployeeRoleType $expected): void
    {
        if ($role->type !== $expected) {
            throw ValidationException::withMessages([
                'employee_role_id' => ['نوع الدور لا يناسب هذا الموظف.'],
            ]);
        }
    }

    /**
     * التحقق من إمكانية إسناد الدور للموظف حسب نطاق الموظف وصلاحية المنفذ.
     */
    public function ensureAssignableToEmployee(
        EmployeeRole $role,
        User $actor,
        EmployeeType $employeeType
    ): void {
        $this->ensureOwnedBy($role, $actor);

        // أدمن المنصة يستطيع إسناد أي دور عام من أدوار المنصة لموظف المنصة.
        if ($actor->isAdmin() && $employeeType === EmployeeType::AdminStaff) {
            if (
                $role->partner_id !== null
                || ! $role->type->isAdminSide()
            ) {
                abort(403, __('messages.forbidden'));
            }

            return;
        }

        // موظفو الشركاء يظلون مقيدين بدور partner_staff.
        $expected = $employeeType === EmployeeType::AdminStaff
            ? EmployeeRoleType::AdminStaff
            : EmployeeRoleType::PartnerStaff;

        $this->ensureRoleTypeFits($role, $expected);
    }

    /**
     * نوع الدور المتوقع لموظف حسب employee_type بتاعه.
     */
    public function expectedTypeFor(User $employee): EmployeeRoleType
    {
        return $employee->employee_type === EmployeeType::AdminStaff
            ? EmployeeRoleType::AdminStaff
            : EmployeeRoleType::PartnerStaff;
    }

}
