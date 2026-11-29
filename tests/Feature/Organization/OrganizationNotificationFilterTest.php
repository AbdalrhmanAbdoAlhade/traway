<?php

namespace Tests\Feature\Organization;

use App\Models\Organization;
use App\Notifications\TrawayNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsTenants;
use Tests\TestCase;

class OrganizationNotificationFilterTest extends TestCase
{
    use BuildsTenants;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->bootTenants();
    }

    public function test_category_and_unread_filters_are_scoped_to_the_current_organization(): void
    {
        $organization = $this->createOrganization(Organization::TYPE_COMPANY);
        $other = $this->createOrganization(Organization::TYPE_COMPANY);
        $owner = $this->createUser('filter-owner@example.test');
        $membership = $this->createMembership($owner, $organization, owner: true);

        foreach ([
            ['tour.published', 'Tour published', 'bookings'],
            ['payout.ready', 'Payout ready', 'finance'],
            ['employee.invited', 'Employee invited', 'team'],
        ] as [$type, $title, $category]) {
            $owner->notify(new TrawayNotification($type, $title, $title, [
                'organization_id' => $organization->id,
                'target' => ['screen' => 'CompanyDashboard', 'id' => 1],
            ]));
        }

        $owner->notify(new TrawayNotification('payout.ready', 'Foreign', 'Foreign', [
            'organization_id' => $other->id,
        ]));

        $this->bindTokenTo($owner, $membership);
        $this->actingAs($owner, 'sanctum');

        $this->getJson('/api/v1/organizations/'.$organization->id.'/notifications?category=finance')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Payout ready');

        $this->getJson('/api/v1/organizations/'.$organization->id.'/notifications?unread=1')
            ->assertOk()
            ->assertJsonCount(3, 'data');

        $this->getJson('/api/v1/organizations/'.$organization->id.'/notifications?category=team')
            ->assertOk()
            ->assertJsonPath('data.0.target.screen', 'CompanyDashboard');
    }

    public function test_a_non_member_cannot_read_the_organization_inbox(): void
    {
        $organization = $this->createOrganization(Organization::TYPE_COMPANY);
        $outsider = $this->createUser('outsider@example.test');
        $this->actingAs($outsider, 'sanctum');

        $this->getJson('/api/v1/organizations/'.$organization->id.'/notifications')
            ->assertForbidden();
    }
}
