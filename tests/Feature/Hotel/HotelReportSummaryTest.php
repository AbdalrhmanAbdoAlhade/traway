<?php

namespace Tests\Feature\Hotel;

use App\Models\Organization;
use App\Services\Hotel\HotelReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsTenants;
use Tests\TestCase;

class HotelReportSummaryTest extends TestCase
{
    use BuildsTenants;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->bootTenants();
    }

    public function test_summary_returns_usd_kpis_sources_room_types_and_arrivals(): void
    {
        $organization = $this->createOrganization(Organization::TYPE_HOTEL);
        $hotel = $organization->hotels()->create(['name' => ['en' => 'H'], 'city' => 'Amman']);
        $owner = $this->createUser('hotel-owner@example.test');
        $membership = $this->createMembership($owner, $organization, owner: true);

        $summary = app(HotelReportService::class)->summary($organization, $membership, $hotel->id, 'month');

        $this->assertSame('USD', $summary['currency']);
        $this->assertArrayHasKey('revenue', $summary['kpis']);
        $this->assertArrayHasKey('occupancy', $summary['kpis']);
        $this->assertArrayHasKey('adr', $summary['kpis']);
        $this->assertArrayHasKey('cancellation_rate', $summary['kpis']);
        $this->assertIsArray($summary['guest_sources']);
        $this->assertIsArray($summary['room_types']);
        $this->assertIsArray($summary['arrivals']);
    }

    public function test_invalid_period_is_rejected_by_the_endpoint(): void
    {
        $organization = $this->createOrganization(Organization::TYPE_HOTEL);
        $owner = $this->createUser('hotel-owner2@example.test');
        $membership = $this->createMembership($owner, $organization, owner: true);
        $this->bindTokenTo($owner, $membership);
        $this->actingAs($owner, 'sanctum');

        $this->getJson('/api/v1/organizations/'.$organization->id.'/hotel-reports/summary?period=day')
            ->assertUnprocessable();
    }
}
