<?php

namespace Tests\Feature\Admin;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsTenants;
use Tests\TestCase;

class NewAdminSurfacesTest extends TestCase
{
    use BuildsTenants;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->bootTenants();
    }

    public function test_platform_staff_can_read_notifications_finance_content_and_support(): void
    {
        $this->actingAs($this->platformAdmin, 'sanctum');

        $this->getJson('/api/v1/admin/notifications')->assertOk();
        $this->getJson('/api/v1/admin/notifications/unread-count')->assertOk();

        $this->getJson('/api/v1/admin/finance/summary')->assertOk()
            ->assertJsonPath('data.currency', 'USD')
            ->assertJsonStructure(['data' => ['kpis' => [
                'total_payments', 'platform_commission', 'available_dues', 'refunded',
            ], 'recent_transactions', 'settlements', 'commission_by_service']]);

        $this->getJson('/api/v1/admin/offers')->assertOk();
        $this->getJson('/api/v1/admin/faqs')->assertOk();
        $this->getJson('/api/v1/admin/legal')->assertOk();
        $this->getJson('/api/v1/admin/support/tickets')->assertOk();
    }

    public function test_a_normal_customer_cannot_open_admin_surfaces(): void
    {
        $customer = $this->createUser('plain@example.test');
        $this->actingAs($customer, 'sanctum');

        $this->getJson('/api/v1/admin/notifications')->assertForbidden();
        $this->getJson('/api/v1/admin/finance/summary')->assertForbidden();
        $this->getJson('/api/v1/admin/support/tickets')->assertForbidden();
    }
}
