<?php

namespace App\Models;

use App\Enums\EmployeeType;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use App\Models\EmployeeRole;
use App\Support\Permissions;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
    'name',
    'email',
    'phone',
    'password',
    'role',
    'employee_type',
    'employee_role_id',
    'partner_id',
    'permissions',
    'status',
    'preferred_locale',
    'email_verified_at',
    'last_login_at',
];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'role' => UserRole::class,
            'employee_type' => EmployeeType::class,
            'status' => UserStatus::class,
            'permissions' => 'array',
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function isOwner(): bool
    {
        return $this->role->isOwner();
    }

    public function isEmployee(): bool
    {
        return $this->role === UserRole::Employee;
    }

    public function isAdminStaff(): bool
    {
        return $this->isEmployee() && $this->employee_type === EmployeeType::AdminStaff;
    }

    public function isPartnerStaff(): bool
    {
        return $this->isEmployee() && $this->employee_type === EmployeeType::PartnerStaff;
    }


    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordNotification($token));
    }
    public function employeeRole(): BelongsTo
{
    return $this->belongsTo(EmployeeRole::class);
}

       public function effectivePermissions(): array
{
    // الأدمن يحصل على جميع صلاحيات لوحة تحكم الإدارة
    if ($this->isAdmin()) {
        return array_fill_keys(
            array_keys(Permissions::ADMIN_MODULES),
            Permissions::ACTIONS
        );
    }

    // صلاحيات المستخدم المباشرة لها الأولوية
    if ($this->permissions) {
        return $this->permissions;
    }

    // وإلا يرث صلاحيات الدور
    return $this->employeeRole?->permissions ?? [];
}

    public function hasPermission(string $module, string $action = 'view'): bool
    {
        if ($this->isAdmin() || $this->isOwner()) {
            return true;
        }

        return in_array($action, $this->effectivePermissions()[$module] ?? [], true);
    }

}
