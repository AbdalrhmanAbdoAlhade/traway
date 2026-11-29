<?php

namespace App\Jobs;

use App\Models\OrganizationDocument;
use App\Models\SettlementPeriod;
use App\Services\Support\NotificationService;
use Carbon\CarbonImmutable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;

class NotifyExpiringDocumentsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function handle(NotificationService $notifications): void
    {
        $today = CarbonImmutable::today();
        $limit = $today->addDays((int) config('traway.documents.expiry_warning_days', 40));

        // Expiry is a real state, not only a warning. Mark the document and put
        // every still-pending settlement of that partner on a document hold. The
        // payout service already refuses transfers without valid documents; this
        // makes the state visible on the finance screen too.
        OrganizationDocument::query()
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', $today->toDateString())
            ->whereIn('status', [
                OrganizationDocument::STATUS_PENDING,
                OrganizationDocument::STATUS_VERIFIED,
            ])
            ->update(['status' => OrganizationDocument::STATUS_EXPIRED]);

        $heldOrganizations = OrganizationDocument::query()
            ->where('status', OrganizationDocument::STATUS_EXPIRED)
            ->pluck('organization_id')
            ->unique();

        if ($heldOrganizations->isNotEmpty()) {
            SettlementPeriod::query()
                ->whereIn('organization_id', $heldOrganizations)
                ->where('status', SettlementPeriod::STATUS_PENDING)
                ->update(['hold_reason' => 'document_expired']);

            $notifications->sendToPlatformStaff(
                'document_expired',
                'Partner document expired',
                $heldOrganizations->count().' partner(s) have an expired document; pending settlements are on hold.',
                ['target' => ['screen' => 'AdminPartners', 'id' => null]],
            );
        }

        OrganizationDocument::query()
            ->with('organization')
            ->whereIn('status', [
                OrganizationDocument::STATUS_PENDING,
                OrganizationDocument::STATUS_VERIFIED,
            ])
            ->whereNotNull('expires_at')
            ->whereBetween('expires_at', [$today->toDateString(), $limit->toDateString()])
            ->orderBy('expires_at')
            ->chunkById(100, function ($documents) use ($notifications, $today): void {
                foreach ($documents as $document) {
                    $organization = $document->organization;

                    if ($organization === null) {
                        continue;
                    }

                    $cacheKey = 'document-expiry:'.$organization->getKey().':'.$today->toDateString();

                    if (! Cache::add($cacheKey, true, $today->endOfDay())) {
                        continue;
                    }

                    $notifications->sendToOrganization(
                        $organization,
                        'document.expiring',
                        'Legal document expiring soon',
                        'A legal document expires on '.$document->expires_at?->toDateString().'. Upload a replacement before the payout review.',
                        [
                            'document_id' => $document->getKey(),
                            'expires_at' => $document->expires_at?->toDateString(),
                        ],
                        '/settings/documents',
                    );
                }
            });
    }
}
