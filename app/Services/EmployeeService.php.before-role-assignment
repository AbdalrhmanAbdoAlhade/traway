<?php

namespace App\Services;

use App\Enums\EmployeeRoleType;
use App\Enums\EmployeeType;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\EmployeeRole;
use App\Models\User;
use App\Notifications\EmployeeCredentialsNotification;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EmployeeService
{
    public function __construct(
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

    /**
     * إنشاء حساب موظف.
     *
     * الحساب يُنشأ بحالة Active مباشرةً مع كلمة مرور عشوائية،
     * ويُرسل للموظف إيميل ببريده وكلمة المرور ليتمكن من الدخول فوراً.
     */
    public function create(User $creator, array $data): User
    {
        $plainPassword = $this->generateRandomPassword();

        $employee = DB::transaction(function () use ($creator, $data, $plainPassword) {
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
                'password' => $plainPassword, // يُهشَّش تلقائياً عبر cast في النموذج
                'role' => UserRole::Employee,
                'employee_type' => $creator->isAdmin() ? EmployeeType::AdminStaff : EmployeeType::PartnerStaff,
                'employee_role_id' => $role->id,
                'partner_id' => $creator->isAdmin() ? null : $creator->partner_id,
                'permissions' => $data['permissions'] ?? null, // null = يرث صلاحيات الدور
                'status' => UserStatus::Active, // الحساب جاهز فوراً
                'email_verified_at' => now(), // البريد موثوق لأنه أُنشأ بواسطة مالك/أدمن
            ]);
        });

        // إرسال إيميل ببيانات الدخول (البريد + كلمة المرور) بدلاً من رابط التفعيل
        $employee->notify(new EmployeeCredentialsNotification($plainPassword, $creator->name));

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

    /**
     * إعادة إرسال بيانات الدخول: توليد كلمة مرور عشوائية جديدة وإيميلها للموظف.
     *
     * - الموظف الموقوف لا يمكن إرسال بياناته — يجب تفعيله أولاً (setStatus = active).
     * - الموظف Pending (قديم) يتم تفعيله تلقائياً مع توليد كلمة المرور.
     * - الموظف Active تُستبدل كلمة مروره بكلمة جديدة.
     */
    public function resendInvitation(User $actor, User $employee): void
    {
        $this->ensureSameScope($actor, $employee);

        if ($employee->status === UserStatus::Suspended) {
            throw ValidationException::withMessages([
                'employee' => ['لا يمكن إرسال بيانات الدخول لموظف موقوف. فعّل الحساب أولاً.'],
            ]);
        }

        $plainPassword = $this->generateRandomPassword();

        $employee->forceFill([
            'password' => $plainPassword, // يُهشَّش تلقائياً
            'status' => UserStatus::Active,
            'email_verified_at' => $employee->email_verified_at ?? now(),
        ])->save();

        $employee->notify(new EmployeeCredentialsNotification($plainPassword, $actor->name));
    }

    public function delete(User $actor, User $employee): void
    {
        $this->ensureSameScope($actor, $employee);

        $employee->delete(); // SoftDeletes
    }

    /**
     * توليد كلمة مرور عشوائية قوية (16 حرف: حروف كبيرة وصغيرة وأرقام ورموز).
     */
    private function generateRandomPassword(int $length = 16): string
    {
        $upper = 'ABCDEFGHJKLMNPQRSTUVWXYZ'; // بدون I, O لتجنب اللبس
        $lower = 'abcdefghijkmnpqrstuvwxyz'; // بدون l, o
        $digits = '23456789'; // بدون 0, 1
        $symbols = '!@#$%^&*()-_=+';

        $pool = $upper . $lower . $digits . $symbols;
        $password = '';

        // ضمان وجود حرف واحد على الأقل من كل فئة
        $password .= $upper[random_int(0, strlen($upper) - 1)];
        $password .= $lower[random_int(0, strlen($lower) - 1)];
        $password .= $digits[random_int(0, strlen($digits) - 1)];
        $password .= $symbols[random_int(0, strlen($symbols) - 1)];

        for ($i = 4; $i < $length; $i++) {
            $password .= $pool[random_int(0, strlen($pool) - 1)];
        }

        return str_shuffle($password);
    }

    public function ensureSameScope(User $actor, User $employee): void
    {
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
