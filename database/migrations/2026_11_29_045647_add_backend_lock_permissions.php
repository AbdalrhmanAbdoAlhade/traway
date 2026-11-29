<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('permissions') || ! Schema::hasTable('roles')) {
            return;
        }

        $now = now();
        $permissions = [
            ['platform.content.view', 'content', 'normal', 'View offers, destinations, legal pages and FAQs'],
            ['platform.content.manage', 'content', 'sensitive', 'Create, edit and deactivate offers, destinations, legal pages and FAQs'],
            ['platform.support.view', 'support', 'sensitive', 'View customer support inbox and conversations'],
            ['platform.support.manage', 'support', 'sensitive', 'Reply to and change the status of support tickets'],
        ];

        foreach ($permissions as [$name, $domain, $sensitivity, $description]) {
            DB::table('permissions')->updateOrInsert(
                ['name' => $name, 'guard_name' => 'web'],
                [
                    'family' => 'platform',
                    'domain' => $domain,
                    'description' => $description,
                    'sensitivity' => $sensitivity,
                    'scope_requirement' => 'platform_global',
                    'allowed_org_types' => null,
                    'updated_at' => $now,
                    'created_at' => $now,
                ]
            );
        }

        $rolePermissions = [
            'platform_super_admin' => array_column($permissions, 0),
            'platform_content' => ['platform.content.view', 'platform.content.manage'],
            'platform_support' => ['platform.support.view', 'platform.support.manage', 'platform.content.view'],
        ];

        foreach ($rolePermissions as $roleName => $names) {
            $roleId = DB::table('roles')->where('name', $roleName)->where('guard_name', 'web')->value('id');

            if ($roleId === null) {
                continue;
            }

            $permissionIds = DB::table('permissions')->whereIn('name', $names)->where('guard_name', 'web')->pluck('id');

            foreach ($permissionIds as $permissionId) {
                DB::table('role_has_permissions')->updateOrInsert(
                    ['permission_id' => $permissionId, 'role_id' => $roleId],
                    []
                );
            }
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('permissions')) {
            return;
        }

        $ids = DB::table('permissions')->whereIn('name', [
            'platform.content.view', 'platform.content.manage',
            'platform.support.view', 'platform.support.manage',
        ])->pluck('id');

        if (Schema::hasTable('role_has_permissions')) {
            DB::table('role_has_permissions')->whereIn('permission_id', $ids)->delete();
        }

        DB::table('permissions')->whereIn('id', $ids)->delete();
    }
};
