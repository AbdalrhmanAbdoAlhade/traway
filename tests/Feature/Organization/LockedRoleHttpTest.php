<?php

namespace Tests\Feature\Organization;

use App\Models\Organization;
use App\Models\Permission;
use App\Models\Role;
use App\Services\Organization\OrganizationRoleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuildsTenants;
use Tests\TestCase;

class LockedRoleHttpTest extends TestCase
{
    use BuildsTenants;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->bootTenants();
    }

    public function test_owner_can_create_sync_update_and_delete_a_custom_role_over_http(): void
    {
        [$organization, $owner, $membership] = $this->companyOwner('owner-crud@example.test');
        $this->bindTokenTo($owner, $membership);
        $this->actingAs($owner, 'sanctum');

        $created = $this->postJson($this->rolesUrl($organization), [
            'name' => 'Booking desk',
            'description' => 'Handles bookings',
            'permissions' => ['bookings.view'],
        ])->assertCreated()->assertJsonPath('data.name', 'Booking desk');

        $roleId = $created->json('data.id');

        $this->putJson($this->rolesUrl($organization).'/'.$roleId.'/permissions', [
            'permissions' => ['bookings.view', 'bookings.update'],
        ])->assertOk()->assertJsonCount(2, 'data.permissions');

        $this->patchJson($this->rolesUrl($organization).'/'.$roleId, [
            'name' => 'Booking team',
        ])->assertOk()->assertJsonPath('data.name', 'Booking team');

        $this->deleteJson($this->rolesUrl($organization).'/'.$roleId)
            ->assertOk();

        $this->assertDatabaseMissing('roles', ['id' => $roleId]);
    }

    public function test_missing_or_invalid_permissions_are_validation_errors(): void
    {
        [$organization, $owner, $membership] = $this->companyOwner('owner-validation@example.test');
        $this->bindTokenTo($owner, $membership);
        $this->actingAs($owner, 'sanctum');

        $this->postJson($this->rolesUrl($organization), [
            'name' => 'No permissions',
        ])->assertUnprocessable()->assertJsonValidationErrors('permissions');

        $this->postJson($this->rolesUrl($organization), [
            'name' => 'Unknown permission',
            'permissions' => ['does.not.exist'],
        ])->assertUnprocessable()->assertJsonPath('code', 'business_rule');
    }

    public function test_deleting_a_role_with_members_returns_http_409(): void
    {
        [$organization, $owner, $membership] = $this->companyOwner('owner-409@example.test');
        $role = app(OrganizationRoleService::class)->create($organization, $owner, [
            'name' => 'Assigned desk',
            'permissions' => ['bookings.view'],
        ]);

        $member = $this->createUser('assigned@example.test');
        DB::table('model_has_roles')->insert([
            'role_id' => $role->id,
            'model_type' => $member->getMorphClass(),
            'model_id' => $member->id,
            'organization_id' => $organization->id,
        ]);

        $this->bindTokenTo($owner, $membership);
        $this->actingAs($owner, 'sanctum');

        $this->deleteJson($this->rolesUrl($organization).'/'.$role->id)
            ->assertStatus(409)
            ->assertJsonPath('code', 'conflict');
    }

    public function test_an_actor_cannot_grant_a_permission_they_do_not_hold(): void
    {
        [$organization, $owner] = $this->companyOwner('owner-escalation@example.test');
        $roles = app(OrganizationRoleService::class);

        $managerRole = $roles->create($organization, $owner, [
            'name' => 'Role manager',
            'permissions' => ['roles.view', 'bookings.view'],
        ]);

        $employee = $this->createUser('role-manager@example.test');
        $membership = $this->createMembership($employee, $organization);
        DB::table('model_has_roles')->insert([
            'role_id' => $managerRole->id,
            'model_type' => $employee->getMorphClass(),
            'model_id' => $employee->id,
            'organization_id' => $organization->id,
        ]);
        DB::table('membership_permissions')->insert([
            'membership_id' => $membership->id,
            'permission_id' => Permission::query()->where('name', 'roles.manage')->value('id'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->tenantResolver()->forget($employee);

        $this->bindTokenTo($employee, $membership);
        $this->actingAs($employee, 'sanctum');

        $this->postJson($this->rolesUrl($organization), [
            'name' => 'Escalated desk',
            'permissions' => ['bookings.refund'],
        ])->assertUnprocessable()->assertJsonPath('code', 'business_rule');
    }

    public function test_owner_template_cannot_be_updated_or_deleted(): void
    {
        [$organization, $owner, $membership] = $this->companyOwner('owner-template@example.test');
        $ownerRole = Role::query()
            ->where('name', 'company_owner')
            ->where('organization_id', $organization->id)
            ->firstOrFail();

        $this->bindTokenTo($owner, $membership);
        $this->actingAs($owner, 'sanctum');

        $this->patchJson($this->rolesUrl($organization).'/'.$ownerRole->id, [
            'name' => 'Hijacked owner',
        ])->assertUnprocessable()->assertJsonPath('code', 'business_rule');

        $this->deleteJson($this->rolesUrl($organization).'/'.$ownerRole->id)
            ->assertUnprocessable()->assertJsonPath('code', 'business_rule');
    }

    public function test_a_member_of_another_tenant_cannot_touch_this_role_by_idor(): void
    {
        [$orgA, $ownerA] = $this->companyOwner('owner-idor-a@example.test');
        [$orgB, $ownerB, $membershipB] = $this->companyOwner('owner-idor-b@example.test');
        $roleA = app(OrganizationRoleService::class)->create($orgA, $ownerA, [
            'name' => 'Only A',
            'permissions' => ['bookings.view'],
        ]);

        $this->bindTokenTo($ownerB, $membershipB);
        $this->actingAs($ownerB, 'sanctum');

        $this->patchJson($this->rolesUrl($orgA).'/'.$roleA->id, [
            'name' => 'Cross tenant',
        ])->assertForbidden();
    }

    private function companyOwner(string $email): array
    {
        $organization = $this->createOrganization(Organization::TYPE_COMPANY);
        $owner = $this->createUser($email);
        $membership = $this->createMembership($owner, $organization, owner: true);
        $this->attachRoleByName($owner, $organization, 'company_owner');

        return [$organization, $owner, $membership];
    }

    private function rolesUrl(Organization $organization): string
    {
        return '/api/v1/organizations/'.$organization->id.'/roles';
    }
}
