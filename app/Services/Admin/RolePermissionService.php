<?php

namespace App\Services\Admin;

use App\Exceptions\BusinessRuleException;
use App\Models\Organization;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\Authorization\AuthorizationService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Platform role and permission administration. System roles are immutable and
 * only platform permissions may be attached to a platform role.
 */
class RolePermissionService
{
    public function __construct(
        private readonly AuthorizationService $authz) {}

    /**
     * @return Collection<int, Role>
     */
    public function platformRoles(): Collection
    {
        return Role::query()
            ->where('family', Role::FAMILY_PLATFORM)
            ->whereNotNull('organization_id')
            ->with('permissions')
            ->orderBy('name')
            ->get();
    }

    /**
     * @return Collection<int, Permission>
     */
    public function platformPermissions(): Collection
    {
        return Permission::query()
            ->where('family', Permission::FAMILY_PLATFORM)
            ->orderBy('domain')
            ->orderBy('name')
            ->get();
    }

    /**
     * @param  array{name:string,description?:?string,permissions?:array<int,string>}  $data
     */
    public function createRole(array $data, User $actor): Role
    {
        $platform = $this->platformOrganization();
        $this->authz->useTeam($platform);

        if (Role::query()->where('organization_id', $platform->getKey())->where('name', $data['name'])->exists()) {
            throw new BusinessRuleException('A platform role with this name already exists.');
        }

        return DB::transaction(function () use ($data, $actor, $platform) {
            $role = Role::create([
                'name' => $data['name'],
                'guard_name' => 'web',
                'organization_id' => $platform->getKey(),
                'family' => Role::FAMILY_PLATFORM,
                'is_system' => false,
                'is_template' => false,
                'description' => $data['description'] ?? null,
                'created_by' => $actor->getKey(),
            ]);

            $this->sync($role, $data['permissions'] ?? []);

            return $role->load('permissions');
        });
    }

    /**
     * @param  array{name?:string,description?:?string,permissions?:array<int,string>}  $data
     */
    public function updateRole(Role $role, array $data, User $actor): Role
    {
        $this->assertPlatformRole($role);

        if ($role->is_system) {
            throw new BusinessRuleException('System roles cannot be edited.');
        }

        return DB::transaction(function () use ($role, $data) {
            $role->fill(array_intersect_key($data, array_flip(['name', 'description'])))->save();

            if (array_key_exists('permissions', $data)) {
                $this->sync($role, $data['permissions']);
            }

            return $role->refresh()->load('permissions');
        });
    }

    public function deleteRole(Role $role, User $actor): void
    {
        $this->assertPlatformRole($role);

        if ($role->is_system) {
            throw new BusinessRuleException('System roles cannot be deleted.');
        }

        if ($role->users()->exists()) {
            throw new BusinessRuleException('Remove the role from all staff before deleting it.');
        }

        $role->delete();

    }

    /**
     * @param  array<int, string>  $permissionNames
     */
    public function sync(Role $role, array $permissionNames): void
    {
        $permissions = Permission::query()
            ->where('family', Permission::FAMILY_PLATFORM)
            ->whereIn('name', $permissionNames)
            ->pluck('name')
            ->all();

        if (count($permissions) !== count(array_unique($permissionNames))) {
            throw new BusinessRuleException('One or more permissions are not platform permissions.');
        }

        $role->syncPermissions($permissions);
    }

    private function assertPlatformRole(Role $role): void
    {
        if (! $role->isPlatform()) {
            throw new BusinessRuleException('This role is not a platform role.');
        }
    }

    private function platformOrganization(): Organization
    {
        return Organization::query()
            ->where('type', Organization::TYPE_PLATFORM)
            ->where('status', Organization::STATUS_ACTIVE)
            ->firstOrFail();
    }
}
