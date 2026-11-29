<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\OrganizationDocument;
use App\Services\Organization\OrganizationDocumentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Platform review of partner legal documents. A wrong decision here directly
 * blocks or unlocks partner payouts, so every call is permission-gated.
 */
class OrganizationDocumentController extends Controller
{
    public function __construct(
        private readonly OrganizationDocumentService $documents,
    ) {}

    public function index(Request $request, Organization $organization): JsonResponse
    {
        $this->authorize('viewAny', OrganizationDocument::class);

        $validated = $request->validate([
            'status' => ['nullable', Rule::in(OrganizationDocumentService::STATUSES)],
        ]);

        return response()->json([
            'data' => $this->documents->list($organization, $validated['status'] ?? null),
        ]);
    }

    public function verify(Request $request, Organization $organization, OrganizationDocument $document): JsonResponse
    {
        $this->authorize('verify', $document);

        abort_unless((int) $document->organization_id === (int) $organization->getKey(), 404);

        $validated = $request->validate([
            'status' => ['required', Rule::in([
                OrganizationDocument::STATUS_VERIFIED,
                OrganizationDocument::STATUS_REJECTED,
            ])],
            'rejection_reason' => ['nullable', 'string', 'max:1000', 'required_if:status,rejected'],
            'expires_at' => ['nullable', 'date', 'after:today'],
        ]);

        return response()->json([
            'data' => $this->documents->verify($request->user(), $document, $validated),
        ]);
    }

    public function download(Organization $organization, OrganizationDocument $document): StreamedResponse
    {
        $this->authorize('view', $document);

        abort_unless((int) $document->organization_id === (int) $organization->getKey(), 404);

        return Storage::disk('local')->download($document->file_path, $document->original_name);
    }
}
