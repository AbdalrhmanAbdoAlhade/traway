<?php

namespace Tests\Feature\Finance;

use App\Jobs\NotifyExpiringDocumentsJob;
use App\Models\Organization;
use App\Models\OrganizationDocument;
use App\Models\SettlementPeriod;
use App\Services\Support\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\Concerns\BuildsTenants;
use Tests\TestCase;

class SettlementDocumentHoldTest extends TestCase
{
    use BuildsTenants;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->bootTenants();
    }

    public function test_an_expired_partner_document_marks_the_document_and_holds_pending_settlements(): void
    {
        Cache::flush();

        $organization = $this->createOrganization(Organization::TYPE_COMPANY);
        $document = OrganizationDocument::create([
            'organization_id' => $organization->id,
            'type' => 'tourism_license',
            'file_path' => 'organizations/'.$organization->id.'/license.pdf',
            'original_name' => 'license.pdf',
            'mime_type' => 'application/pdf',
            'size_bytes' => 100,
            'status' => OrganizationDocument::STATUS_VERIFIED,
            'expires_at' => now()->subDay()->toDateString(),
        ]);

        $settlement = SettlementPeriod::create([
            'organization_id' => $organization->id,
            'period_start' => now()->subMonth()->startOfMonth()->toDateString(),
            'period_end' => now()->subMonth()->endOfMonth()->toDateString(),
            'status' => SettlementPeriod::STATUS_PENDING,
            'sales_cents' => 100000,
            'commission_cents' => -10000,
            'due_cents' => 90000,
            'net_cents' => 90000,
        ]);

        (new NotifyExpiringDocumentsJob)->handle(app(NotificationService::class));

        $this->assertSame(OrganizationDocument::STATUS_EXPIRED, $document->refresh()->status);
        $this->assertSame('document_expired', $settlement->refresh()->hold_reason);
    }
}
