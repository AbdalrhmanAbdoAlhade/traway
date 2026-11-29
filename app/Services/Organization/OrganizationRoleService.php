<?php

namespace App\Services\Organization;

use App\Exceptions\BusinessRuleException;
use App\Models\Organization;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\Authorization\AuthorizationService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Custom roles inside one tenant. The permission boundary is always evaluated
 * in the role's organization; owner/system roles are immutable and a role with
 * members cannot be deleted.
 */
class OrganizationRoleService
{
    public function __construct(private readonly AuthorizationService $authz) {}

    /**
     * @return Collection<int, Role>
     */
    public function list(Organization $organization, User $actor): Collection
    {
        $this->assert($actor, 'roles.view', $organization);

        $ownerTemplates = array_keys(config('authorization.protected_owner_templates', []));

        return Role::query()
            ->with('permissions')
            ->where('organization_id', $organization->getKey())
            ->where('family', Role::FAMILY_ORGANIZATION)
            ->where('is_template', false)
            ->whereNotIn('name', $ownerTemplates)
            ->orderBy('name')
            ->get();
    }

    /**
     * Templates copied into an organization when it was created; the owner
     * template is intentionally excluded because it cannot be edited.
     *
     * @return Collection<int, Role>
     */
    public function templates(Organization $organization, User $actor): Collection
    {
        $this->assert($actor, 'roles.view', $organization);

        $ownerTemplates = array_keys(config('authorization.protected_owner_templates', []));

        return Role::query()
            ->with('permissions')
            ->where('is_template', true)
            ->whereNull('organization_id')
            ->whereNotIn('name', $ownerTemplates)
            ->orderBy('name')
            ->get()
            ->filter(fn (Role $role) => $role->permissions->every(
                fn (Permission $permission) => $permission->allowedForOrganizationType($organization->type)
                    && ! $permission->isPlatform()
            ))
            ->values();
    }

    /**
     * @param  array{name:string,description?:?string,permissions:array<int,string>}  $data
     */
    public function create(Organization $organization, User $actor, array $data): Role
    {
        $this->assert($actor, 'roles.manage', $organization);
        $this->assertMutableType($organization);

        $name = trim($data['name']);
        $this->assertNameAvailable($organization, $name);

        if (empty($data['permissions'])) {
            throw new BusinessRuleException('A role needs at least one permission.');
        }

        $permissions = $this->validatedPermissions($organization, $data['permissions'], $actor);

        return DB::transaction(function () use ($organization, $actor, $name, $data, $permissions) {
            $role = Role::create([
                'name' => $name,
                'guard_name' => 'web',
                'organization_id' => $organization->getKey(),
                'family' => Role::FAMILY_ORGANIZATION,
                'is_system' => false,
                'is_template' => false,
                'description' => $data['description'] ?? null,
                'created_by' => $actor->getKey(),
            ]);

            $role->syncPermissions($permissions);

            return $role->load('permissions');
        });
    }

    /**
     * @param  array{name?:string,description?:?string,permissions?:array<int,string>}  $data
     */
    public function update(Organization $organization, Role $role, User $actor, array $data): Role
    {
        $this->assert($actor, 'roles.manage', $organization);
        $this->assertRoleInOrganization($role, $organization);
        $this->assertMutable($role, $organization);

        if (array_key_exists('name', $data)) {
            $name = trim((string) $data['name']);
            $this->assertNameAvailable($organization, $name, $role->getKey());
            $role->name = $name;
        }

        if (array_key_exists('description', $data)) {
            $role->description = $data['description'];
        }

        $permissions = array_key_exists('permissions', $data)
            ? $this->validatedPermissions($organization, $data['permissions'], $actor)
            : null;

        return DB::transaction(function () use ($role, $permissions) {
            $role->save();

            if ($permissions !== null) {
                $role->syncPermissions($permissions);
            }

            return $role->refresh()->load('permissions');
        });
    }

    /**
     * @param  array<int, string>  $permissionNames
     */
    public function syncPermissions(Organization $organization, Role $role, User $actor, array $permissionNames): Role
    {
        $this->assert($actor, 'roles.manage', $organization);
        $this->assertRoleInOrganization($role, $organization);
        $this->assertMutable($role, $organization);

        $role->syncPermissions($this->validatedPermissions($organization, $permissionNames, $actor));

        return $role->refresh()->load('permissions');
    }

    public function delete(Organization $organization, Role $role, User $actor): void
    {
        $this->assert($actor, 'roles.manage', $organization);
        $this->assertRoleInOrganization($role, $organization);
        $this->assertMutable($role, $organization);

        $members = DB::table('model_has_roles')
            ->where('role_id', $role->getKey())
            ->where('organization_id', $organization->getKey())
            ->count();

        if ($members > 0) {
            throw new BusinessRuleException('This role is assigned to members. Reassign them before deleting it.');
        }

        $role->delete();
    }

    /**
     * @param  array<int, string>  $names
     * @return array<int, string>
     */
    private function validatedPermissions(Organization $organization, array $names, User $actor): array
    {
        $names = array_values(array_unique($names));

        $permissions = Permission::query()
            ->whereIn('name', $names)
            ->where('guard_name', 'web')
            ->get();

        if ($permissions->count() !== count($names)) {
            throw new BusinessRuleException('One or more permissions do not exist.');
        }

        foreach ($permissions as $permission) {
            if ($permission->isPlatform()
                || ! $permission->allowedForOrganizationType($organization->type)
                || ! $permission->isDelegable()) {
                throw new BusinessRuleException("Permission {$permission->name} cannot be granted in this organization.");
            }

            if (! $this->authz->allows($actor, $permission->name, $organization)) {
                throw new BusinessRuleException("You cannot grant a permission you do not hold: {$permission->name}.");
            }
        }

        $this->assertViewForEverySection($permissions->pluck('name')->all());

        return $permissions->pluck('name')->all();
    }

    /**
     * A section without its view permission would be silently unreachable.
     *
     * @param  array<int, string>  $names
     */
    private function assertViewForEverySection(array $names): void
    {
        $sections = [
            'tours' => ['prefix' => 'tours.', 'view' => 'tours.view'],
            'bookings' => ['prefix' => 'bookings.', 'view' => 'bookings.view'],
            'visas' => ['prefix' => 'visa_requests.', 'view' => 'visa_requests.view'],
            'team' => ['prefix' => 'employees.', 'view' => 'employees.view'],
            'team_invite' => ['prefix' => 'team.', 'view' => 'employees.view'],
            'reports' => ['prefix' => 'reports.', 'view' => 'reports.view'],
            'settings' => ['prefix' => 'settings.', 'view' => 'settings.view'],
            'profile' => ['prefix' => 'org.profile.', 'view' => 'org.profile.view'],
        ];

        foreach ($sections as $section) {
            $hasAction = collect($names)->contains(fn (string $name) => Str::startsWith($name, $section['prefix']));

            if ($hasAction && ! in_array($section['view'], $names, true)) {
                throw new BusinessRuleException("The {$section['view']} permission is required when granting actions in this section.");
            }
        }
    }

    private function assertNameAvailable(Organization $organization, string $name, ?int $exceptId = null): void
    {
        if ($name === '') {
            throw new BusinessRuleException('A role name is required.');
        }

        $query = Role::query()
            ->where('organization_id', $organization->getKey())
            ->where('guard_name', 'web')
            ->where('name', $name);

        if ($exceptId !== null) {
            $query->whereKeyNot($exceptId);
        }

        if ($query->exists()) {
            throw new BusinessRuleException('A role with this name already exists.');
        }
    }

    private function assertRoleInOrganization(Role $role, Organization $organization): void
    {
        if ((int) $role->organization_id !== (int) $organization->getKey() || $role->is_template) {
            throw new BusinessRuleException('This role does not belong to the organization.');
        }
    }

    private function assertMutable(Role $role, Organization $organization): void
    {
        $ownerTemplate = array_search($organization->type, config('authorization.protected_owner_templates', []), true);

        if ($role->is_system || $role->is_template || $role->name === $ownerTemplate) {
            throw new BusinessRuleException('Owner and system roles are protected and cannot be changed.');
        }
    }

    private function assertMutableType(Organization $organization): void
    {
        if (! in_array($organization->type, [Organization::TYPE_COMPANY, Organization::TYPE_HOTEL, Organization::TYPE_SERVICE_PROVIDER], true)) {
            throw new BusinessRuleException('Custom roles are only available to partner organizations.');
        }
    }

    private function assert(User $actor, string $permission, Organization $organization): void
    {
        if (! $this->authz->allows($actor, $permission, $organization)) {
            abort(403, 'This action is unauthorized.');
        }
    }
}
