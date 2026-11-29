<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Existing deployments need the tour moderation permissions before the new
 * routes can be used. Forward-only and idempotent; no existing role is reduced.
 */
return new class extends Migration
{
    private const PERMISSIONS = [
        [
            'name' => 'platform.tours.view',
            'description' => 'View all partner tours and the review queue',
            'roles' => ['platform_super_admin', 'platform_content', 'platform_support'],
        ],
        [
            'name' => 'platform.tours.review',
            'description' => 'Approve or reject submitted tours',
            'roles' => ['platform_super_admin', 'platform_content'],
        ],
        [
            'name' => 'platform.tours.publish',
            'description' => 'Publish or unpublish approved tours',
            'roles' => ['platform_super_admin', 'platform_content'],
        ],
    ];

    public function up(): void
    {
        $permissions = config('permission.table_names.permissions', 'permissions');
        $roles = config('permission.table_names.roles', 'roles');
        $roleHasPermissions = config('permission.table_names.role_has_permissions', 'role_has_permissions');
        $rolePivot = config('permission.column_names.role_pivot_key', 'role_id');
        $permissionPivot = config('permission.column_names.permission_pivot_key', 'permission_id');

        foreach (self::PERMISSIONS as $permission) {
            DB::table($permissions)->updateOrInsert(
                ['name' => $permission['name'], 'guard_name' => 'web'],
                [
                    'family' => 'platform',
                    'domain' => 'tours',
                    'description' => $permission['description'],
                    'sensitivity' => 'sensitive',
                    'scope_requirement' => 'platform_global',
                    'allowed_org_types' => null,
                ],
            );

            $permissionId = DB::table($permissions)
                ->where('name', $permission['name'])
                ->where('guard_name', 'web')
                ->value('id');

            if ($permissionId === null) {
                continue;
            }

            $roleIds = DB::table($roles)
                ->whereIn('name', $permission['roles'])
                ->where('guard_name', 'web')
                ->where('family', 'platform')
                ->whereNotNull('organization_id')
                ->pluck('id');

            foreach ($roleIds as $roleId) {
                DB::table($roleHasPermissions)->insertOrIgnore([
                    $rolePivot => $roleId,
                    $permissionPivot => $permissionId,
                ]);
            }
        }
    }

    public function down(): void
    {
        $permissions = config('permission.table_names.permissions', 'permissions');
        $roleHasPermissions = config('permission.table_names.role_has_permissions', 'role_has_permissions');
        $permissionPivot = config('permission.column_names.permission_pivot_key', 'permission_id');

        $ids = DB::table($permissions)
            ->whereIn('name', array_column(self::PERMISSIONS, 'name'))
            ->pluck('id');

        DB::table($roleHasPermissions)->whereIn($permissionPivot, $ids)->delete();
        DB::table($permissions)->whereIn('id', $ids)->delete();
    }
};
