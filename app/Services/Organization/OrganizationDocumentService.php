<?php

namespace App\Services\Organization;

use App\Exceptions\BusinessRuleException;
use App\Models\Organization;
use App\Models\OrganizationDocument;
use App\Models\SettlementPeriod;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Legal documents that make a partner payout-eligible. Files are stored on the
 * private disk; verification is a platform decision and is recorded with who
 * and when.
 */
class OrganizationDocumentService
{
    /** @var array<int, string> */
    public const TYPES = [
        'tourism_license',
        'commercial_register',
        'tax_card',
        'hotel_license',
    ];

    public const STATUSES = [
        OrganizationDocument::STATUS_PENDING,
        OrganizationDocument::STATUS_VERIFIED,
        OrganizationDocument::STATUS_REJECTED,
    ];

    /**
     * @return Collection<int, OrganizationDocument>
     */
    public function list(Organization $organization, ?string $status = null): Collection
    {
        return OrganizationDocument::query()
            ->with('verifier:id,name')
            ->where('organization_id', $organization->getKey())
            ->when($status !== null, fn ($q) => $q->where('status', $status))
            ->latest('id')
            ->get();
    }

    /**
     * @param  array{type: string, expires_at?: ?string}  $attributes
     */
    public function store(
        User $actor,
        Organization $organization,
        UploadedFile $file,
        array $attributes,
    ): OrganizationDocument {
        if ($organization->status === Organization::STATUS_CLOSED) {
            throw new BusinessRuleException('A closed organization cannot upload documents.');
        }

        $type = $attributes['type'] ?? null;

        if (! in_array($type, self::TYPES, true)) {
            throw new BusinessRuleException('Unsupported document type.');
        }

        $path = $file->store('organizations/'.$organization->getKey().'/documents', 'local');

        if ($path === false) {
            throw new BusinessRuleException('The document could not be stored.');
        }

        return OrganizationDocument::create([
            'organization_id' => $organization->getKey(),
            'type' => $type,
            'file_path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getClientMimeType() ?: 'application/octet-stream',
            'size_bytes' => (int) $file->getSize(),
            'status' => OrganizationDocument::STATUS_PENDING,
            'expires_at' => $attributes['expires_at'] ?? null,
        ])->refresh();
    }

    /**
     * Only unverified documents can be removed: a verified document is part of
     * the compliance record. Replace it by uploading a new version instead.
     */
    public function delete(OrganizationDocument $document): void
    {
        if ($document->status === OrganizationDocument::STATUS_VERIFIED) {
            throw new BusinessRuleException('A verified document cannot be deleted; upload a replacement instead.');
        }

        Storage::disk('local')->delete($document->file_path);

        $document->delete();
    }

    /**
     * @param  array{status: string, rejection_reason?: ?string, expires_at?: ?string}  $attributes
     */
    public function verify(User $actor, OrganizationDocument $document, array $attributes): OrganizationDocument
    {
        $status = $attributes['status'] ?? null;

        if (! in_array($status, [OrganizationDocument::STATUS_VERIFIED, OrganizationDocument::STATUS_REJECTED], true)) {
            throw new BusinessRuleException('A review decision must verify or reject the document.');
        }

        $reason = trim((string) ($attributes['rejection_reason'] ?? ''));

        if ($status === OrganizationDocument::STATUS_REJECTED && $reason === '') {
            throw new BusinessRuleException('A rejection reason is required.');
        }

        $document->forceFill([
            'status' => $status,
            'rejection_reason' => $status === OrganizationDocument::STATUS_REJECTED ? $reason : null,
            'verified_by' => $actor->getKey(),
            'verified_at' => $status === OrganizationDocument::STATUS_VERIFIED ? now() : null,
            'expires_at' => $attributes['expires_at'] ?? $document->expires_at,
        ])->save();

        if ($status === OrganizationDocument::STATUS_VERIFIED) {
            $stillExpired = OrganizationDocument::query()
                ->where('organization_id', $document->organization_id)
                ->where('status', OrganizationDocument::STATUS_EXPIRED)
                ->exists();

            if (! $stillExpired) {
                SettlementPeriod::query()
                    ->where('organization_id', $document->organization_id)
                    ->where('status', SettlementPeriod::STATUS_PENDING)
                    ->where('hold_reason', 'document_expired')
                    ->update(['hold_reason' => null]);
            }
        }

        return $document->refresh()->load('verifier:id,name');
    }
}
