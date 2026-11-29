<?php

namespace Tests\Feature\Hotel;

use App\Models\Organization;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsTenants;
use Tests\TestCase;

class HotelReportPeriodsHttpTest extends TestCase
{
    use BuildsTenants;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->bootTenants();
    }

    public function test_owner_can_request_all_three_periods(): void
    {
        $organization = $this->createOrganization(Organization::TYPE_HOTEL);
        $hotel = $organization->hotels()->create(['name' => ['en' => 'H'], 'city' => 'Amman']);
        $owner = $this->createUser('period-owner@example.test');
        $membership = $this->createMembership($owner, $organization, owner: true);
        $this->attachRoleByName($owner, $organization, 'hotel_owner');
        $this->bindTokenTo($owner, $membership);
        $this->actingAs($owner, 'sanctum');

        foreach (['7d', 'month', 'year'] as $period) {
            $this->getJson('/api/v1/organizations/'.$organization->id.'/hotel-reports/summary?period='.$period.'&hotel_id='.$hotel->id)
                ->assertOk()
                ->assertJsonPath('data.period', $period)
                ->assertJsonPath('data.currency', 'USD');
        }

        $this->getJson('/api/v1/organizations/'.$organization->id.'/hotel-reports/summary?period=quarter')
            ->assertUnprocessable();
    }

    public function test_reports_require_the_report_permission_and_are_tenant_scoped(): void
    {
        $organization = $this->createOrganization(Organization::TYPE_HOTEL);
        $other = $this->createOrganization(Organization::TYPE_HOTEL);
        $hotel = $organization->hotels()->create(['name' => ['en' => 'H'], 'city' => 'Amman']);

        $frontDesk = $this->createUser('frontdesk@example.test');
        $membership = $this->createMembership($frontDesk, $organization);
        $this->attachRoleByName($frontDesk, $organization, 'reception');
        $this->bindTokenTo($frontDesk, $membership);
        $this->actingAs($frontDesk, 'sanctum');

        $this->getJson('/api/v1/organizations/'.$organization->id.'/hotel-reports/summary?period=month')
            ->assertForbidden();

        $otherOwner = $this->createUser('other-hotel-owner@example.test');
        $otherMembership = $this->createMembership($otherOwner, $other, owner: true);
        $this->attachRoleByName($otherOwner, $other, 'hotel_owner');
        $this->bindTokenTo($otherOwner, $otherMembership);
        $this->actingAs($otherOwner, 'sanctum');

        $this->getJson('/api/v1/organizations/'.$organization->id.'/hotel-reports/summary?period=month&hotel_id='.$hotel->id)
            ->assertForbidden();
    }
}
