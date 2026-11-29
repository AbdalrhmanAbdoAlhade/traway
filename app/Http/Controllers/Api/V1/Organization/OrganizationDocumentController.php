<?php

namespace App\Http\Controllers\Api\V1\Organization;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\OrganizationDocument;
use App\Services\Organization\OrganizationDocumentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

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

    public function store(Request $request, Organization $organization): JsonResponse
    {
        $this->authorize('create', OrganizationDocument::class);

        $validated = $request->validate([
            'type' => ['required', Rule::in(OrganizationDocumentService::TYPES)],
            'expires_at' => ['nullable', 'date', 'after:today'],
            'file' => [
                'required', 'file',
                'max:'.(int) config('traway.uploads.max_kb', 10240),
                'mimes:'.implode(',', (array) config('traway.uploads.document_mimes', ['pdf', 'jpg', 'jpeg', 'png'])),
            ],
        ]);

        $document = $this->documents->store(
            $request->user(),
            $organization,
            $validated['file'],
            ['type' => $validated['type'], 'expires_at' => $validated['expires_at'] ?? null],
        );

        return response()->json(['data' => $document], 201);
    }

    public function show(Organization $organization, OrganizationDocument $document): JsonResponse
    {
        $this->authorize('view', $document);

        abort_unless((int) $document->organization_id === (int) $organization->getKey(), 404);

        return response()->json(['data' => $document->load('verifier:id,name')]);
    }

    public function download(Organization $organization, OrganizationDocument $document): StreamedResponse
    {
        $this->authorize('view', $document);

        abort_unless((int) $document->organization_id === (int) $organization->getKey(), 404);

        return Storage::disk('local')->download($document->file_path, $document->original_name);
    }

    public function destroy(Organization $organization, OrganizationDocument $document): JsonResponse
    {
        $this->authorize('delete', $document);

        abort_unless((int) $document->organization_id === (int) $organization->getKey(), 404);

        $this->documents->delete($document);

        return response()->json(null, 204);
    }
}
