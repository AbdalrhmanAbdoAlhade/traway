<?php

namespace Tests\Feature\Organization;

use App\Models\Organization;
use App\Notifications\TrawayNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsTenants;
use Tests\TestCase;

class OrganizationNotificationTest extends TestCase
{
    use BuildsTenants;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->bootTenants();
    }

    public function test_inbox_is_scoped_to_the_current_organization(): void
    {
        $org = $this->createOrganization(Organization::TYPE_COMPANY);
        $other = $this->createOrganization(Organization::TYPE_COMPANY);
        $owner = $this->createUser('notify-owner@example.test');
        $membership = $this->createMembership($owner, $org, owner: true);

        $owner->notify(new TrawayNotification('tour.published', 'Tour live', 'Published', [
            'organization_id' => $org->id,
            'target' => ['screen' => 'CompanyTours', 'id' => 1],
        ]));
        $owner->notify(new TrawayNotification('tour.published', 'Other tenant', 'Hidden', [
            'organization_id' => $other->id,
        ]));

        $this->bindTokenTo($owner, $membership);
        $this->actingAs($owner, 'sanctum');

        $this->getJson('/api/v1/organizations/'.$org->id.'/notifications')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Tour live');

        $this->getJson('/api/v1/organizations/'.$other->id.'/notifications')->assertForbidden();
    }
}
