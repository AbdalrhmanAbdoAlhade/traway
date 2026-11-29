<?php

namespace App\Services\Organization;

use App\Exceptions\BusinessRuleException;
use App\Models\Organization;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\Authorization\AuthorizationService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Global role templates live with organization_id = NULL and is_template = true.
 * Every organization gets its own copies (is_template = false, team = its id) so
 * an owner can tune an employee role without touching another tenant.
 *
 * A template is copied only when every permission it contains is allowed for the
 * organization type; the Owner template is chosen by name from
 * config/authorization.php. Copying is idempotent.
 */
class RoleTemplateService
{
    public function __construct(
        private readonly AuthorizationService $authz,
    ) {}

    public function provision(Organization $organization): void
    {
        $teamKey = config('permission.column_names.team_foreign_key', 'organization_id');

        $templates = Role::query()
            ->where('is_template', true)
            ->whereNull($teamKey)
            ->with('permissions')
            ->get();

        $ownerTemplates = config('authorization.protected_owner_templates', []);

        DB::transaction(function () use ($templates, $organization, $teamKey, $ownerTemplates) {
            foreach ($templates as $template) {
                if (! $this->appliesTo($template, $organization, $ownerTemplates)) {
                    continue;
                }

                $role = Role::query()->updateOrCreate(
                    [
                        'name' => $template->name,
                        'guard_name' => $template->guard_name,
                        $teamKey => $organization->getKey(),
                    ],
                    [
                        'family' => Role::FAMILY_ORGANIZATION,
                        'is_system' => $template->is_system,
                        'is_template' => false,
                        'description' => $template->description,
                    ]
                );

                $role->syncPermissions($template->permissions->pluck('name')->all());
            }
        });
    }

    /**
     * The organization's copy of its protected Owner role, if it was provisioned.
     */
    public function ownerRole(Organization $organization): ?Role
    {
        // The config maps role template name => organization type, so resolve the
        // name whose value matches this organization's type.
        $name = array_search(
            $organization->type,
            config('authorization.protected_owner_templates', []),
            true
        );

        if ($name === false) {
            return null;
        }

        return Role::query()
            ->where('name', $name)
            ->where('guard_name', 'web')
            ->where(config('permission.column_names.team_foreign_key', 'organization_id'), $organization->getKey())
            ->first();
    }

    /*
    |--------------------------------------------------------------------------
    | Platform CRUD for global templates
    |--------------------------------------------------------------------------
    */

    /**
     * @return Collection<int, Role>
     */
    public function listForUser(User $actor): Collection
    {
        $this->assertPlatform($actor, 'platform.roles.view');

        return Role::query()
            ->where('is_template', true)
            ->whereNull(config('permission.column_names.team_foreign_key', 'organization_id'))
            ->with('permissions')
            ->orderBy('name')
            ->get();
    }

    /**
     * @param  array{name: string, description?: ?string, permissions: array<int, string>}  $attributes
     */
    public function create(User $actor, array $attributes): Role
    {
        $this->assertPlatform($actor, 'platform.roles.manage');

        $name = trim((string) $attributes['name']);
        $permissions = $this->resolvePermissions($attributes['permissions'] ?? []);

        $exists = Role::query()
            ->where('name', $name)
            ->where('guard_name', 'web')
            ->whereNull(config('permission.column_names.team_foreign_key', 'organization_id'))
            ->exists();

        if ($exists) {
            throw new BusinessRuleException('A template with this name already exists.');
        }

        $role = Role::create([
            'name' => $name,
            'guard_name' => 'web',
            'family' => Role::FAMILY_ORGANIZATION,
            'is_template' => true,
            'is_system' => false,
            'description' => $attributes['description'] ?? null,
            'created_by' => $actor->getKey(),
        ]);

        $role->syncPermissions($permissions);

        return $role->load('permissions');
    }

    /**
     * @param  array{name?: string, description?: ?string, permissions?: array<int, string>}  $attributes
     */
    public function update(User $actor, Role $role, array $attributes): Role
    {
        $this->assertPlatform($actor, 'platform.roles.manage');
        $this->assertEditableTemplate($role);

        if (isset($attributes['name'])) {
            $name = trim((string) $attributes['name']);

            $duplicate = Role::query()
                ->where('name', $name)
                ->where('guard_name', $role->guard_name)
                ->whereNull(config('permission.column_names.team_foreign_key', 'organization_id'))
                ->whereKeyNot($role->getKey())
                ->exists();

            if ($duplicate) {
                throw new BusinessRuleException('A template with this name already exists.');
            }

            $role->name = $name;
        }

        if (array_key_exists('description', $attributes)) {
            $role->description = $attributes['description'];
        }

        $role->save();

        if (array_key_exists('permissions', $attributes)) {
            $role->syncPermissions($this->resolvePermissions($attributes['permissions']));
        }

        return $role->refresh()->load('permissions');
    }

    public function delete(User $actor, Role $role): void
    {
        $this->assertPlatform($actor, 'platform.roles.manage');
        $this->assertEditableTemplate($role);

        $role->delete();
    }

    /**
     * @param  array<int, string>  $names
     * @return array<int, string>
     */
    private function resolvePermissions(array $names): array
    {
        $names = array_values(array_unique($names));

        if ($names === []) {
            throw new BusinessRuleException('A template needs at least one permission.');
        }

        $permissions = Permission::query()
            ->whereIn('name', $names)
            ->where('guard_name', 'web')
            ->get();

        if ($permissions->count() !== count($names)) {
            throw new BusinessRuleException('One or more permissions do not exist.');
        }

        if ($permissions->contains(fn (Permission $permission) => $permission->isPlatform())) {
            throw new BusinessRuleException('A partner template cannot contain platform permissions.');
        }

        if ($permissions->contains(fn (Permission $permission) => ! $permission->isDelegable())) {
            throw new BusinessRuleException('A partner template cannot contain non-delegable permissions.');
        }

        return $names;
    }

    private function assertEditableTemplate(Role $role): void
    {
        if (! $role->is_template || $role->organization_id !== null) {
            throw new BusinessRuleException('Only a global role template can be changed here.');
        }

        if ($role->is_system || in_array($role->name, array_keys(config('authorization.protected_owner_templates', [])), true)) {
            throw new BusinessRuleException('A system or owner template is protected and cannot be changed.');
        }
    }

    private function assertPlatform(User $actor, string $permission): void
    {
        $platform = Organization::query()
            ->where('type', Organization::TYPE_PLATFORM)
            ->where('status', Organization::STATUS_ACTIVE)
            ->first();

        if ($platform === null || ! $this->authz->allows($actor, $permission, $platform)) {
            throw new AuthorizationException('This action is unauthorized.');
        }
    }

    /**
     * @param  array<string, string>  $ownerTemplates
     */
    private function appliesTo(Role $template, Organization $organization, array $ownerTemplates): bool
    {
        if (isset($ownerTemplates[$template->name])) {
            return $ownerTemplates[$template->name] === $organization->type;
        }

        $permissions = $template->permissions;

        if ($permissions->isEmpty()) {
            return false;
        }

        return $permissions->every(function (Permission $permission) use ($organization) {
            return ! $permission->isPlatform()
                && $permission->allowedForOrganizationType($organization->type);
        });
    }
}
