<?php

namespace Tests\Feature\Organization;

use App\Exceptions\BusinessRuleException;
use App\Models\Organization;
use App\Services\Organization\OrganizationRoleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuildsTenants;
use Tests\TestCase;

class CustomRoleManagementTest extends TestCase
{
    use BuildsTenants;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->bootTenants();
    }

    public function test_owner_can_create_update_and_delete_an_unassigned_custom_role(): void
    {
        $organization = $this->createOrganization(Organization::TYPE_COMPANY);
        $owner = $this->createUser('owner@example.test');
        $this->createMembership($owner, $organization, owner: true);
        $this->attachRoleByName($owner, $organization, 'company_owner');

        $roles = app(OrganizationRoleService::class);
        $role = $roles->create($organization, $owner, [
            'name' => 'Booking desk',
            'permissions' => ['bookings.view'],
        ]);

        $this->assertSame(['bookings.view'], $role->permissions->pluck('name')->all());

        $updated = $roles->update($organization, $role, $owner, ['name' => 'Booking team']);
        $this->assertSame('Booking team', $updated->name);

        $roles->delete($organization, $updated, $owner);
        $this->assertDatabaseMissing('roles', ['id' => $role->id]);
    }

    public function test_a_role_with_members_cannot_be_deleted(): void
    {
        $organization = $this->createOrganization(Organization::TYPE_COMPANY);
        $owner = $this->createUser('owner2@example.test');
        $this->createMembership($owner, $organization, owner: true);
        $this->attachRoleByName($owner, $organization, 'company_owner');

        $roles = app(OrganizationRoleService::class);
        $role = $roles->create($organization, $owner, [
            'name' => 'Assigned desk',
            'permissions' => ['bookings.view'],
        ]);

        $member = $this->createUser('member@example.test');
        DB::table('model_has_roles')->insert([
            'role_id' => $role->id,
            'model_type' => $member->getMorphClass(),
            'model_id' => $member->id,
            'organization_id' => $organization->id,
        ]);

        $this->expectException(BusinessRuleException::class);
        $roles->delete($organization, $role, $owner);
    }

    public function test_a_role_from_another_tenant_is_not_reachable_by_idor(): void
    {
        $orgA = $this->createOrganization(Organization::TYPE_COMPANY);
        $orgB = $this->createOrganization(Organization::TYPE_COMPANY);
        $ownerA = $this->createUser('ownerA@example.test');
        $this->createMembership($ownerA, $orgA, owner: true);
        $this->attachRoleByName($ownerA, $orgA, 'company_owner');

        $rolesA = app(OrganizationRoleService::class);
        $roleA = $rolesA->create($orgA, $ownerA, [
            'name' => 'Only A',
            'permissions' => ['bookings.view'],
        ]);

        $ownerB = $this->createUser('ownerB@example.test');
        $this->createMembership($ownerB, $orgB, owner: true);
        $this->attachRoleByName($ownerB, $orgB, 'company_owner');

        $this->expectException(BusinessRuleException::class);
        $rolesA->delete($orgB, $roleA, $ownerB);
    }
}
