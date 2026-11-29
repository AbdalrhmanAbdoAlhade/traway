<?php

namespace App\Http\Controllers\Api\V1\Company;

use App\Events\Visa\VisaDocumentRejected;
use App\Http\Resources\VisaApplicationResource;
use App\Models\VisaApplication;
use App\Models\VisaApplicationDocument;
use App\Models\VisaApplicationMessage;
use App\Services\Support\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Tour-company visa desk (design D23).
 *
 * The company may inspect applications assigned to its organization and
 * validate the uploaded documents. Final approval/rejection stays platform-only
 * (VisaApplicationPolicy::decide), matching DEC-07.
 */
class VisaRequestController extends CompanyPortalController
{
    private const STATUSES = [
        VisaApplication::STATUS_SUBMITTED,
        VisaApplication::STATUS_UNDER_REVIEW,
        VisaApplication::STATUS_DOCUMENTS_REQUIRED,
        VisaApplication::STATUS_PROCESSING,
        VisaApplication::STATUS_APPROVED,
        VisaApplication::STATUS_REJECTED,
        VisaApplication::STATUS_CANCELLED,
    ];

    public function __construct(private readonly NotificationService $notifications) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $organization = $this->organization($request);

        $this->authorize('viewAny', VisaApplication::class);

        $validated = $request->validate([
            'status' => ['sometimes', Rule::in(self::STATUSES)],
            'assigned_membership_id' => ['sometimes', 'integer', 'exists:memberships,id'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $query = VisaApplication::query()
            ->where('organization_id', $organization->getKey())
            ->with([
                'user:id,name,email',
                'offering:id,country_code,visa_type,name',
                'booking:id,reference,status',
            ])
            ->latest('id');

        if (! empty($validated['status'])) {
            $query->where('status', $validated['status']);
        }

        if (! empty($validated['assigned_membership_id'])) {
            $query->where('assigned_membership_id', (int) $validated['assigned_membership_id']);
        }

        return VisaApplicationResource::collection(
            $query->paginate($validated['per_page'] ?? 20)
        );
    }

    public function show(Request $request, VisaApplication $application): VisaApplicationResource
    {
        $organization = $this->organization($request);

        $this->applicationIn($organization->getKey(), $application);
        $this->authorize('view', $application);

        return new VisaApplicationResource($application->load([
            'user:id,name,email',
            'offering.documents',
            'booking:id,reference,status',
            'documents',
            'statusHistories',
        ]));
    }

    public function downloadDocument(
        Request $request,
        VisaApplication $application,
        VisaApplicationDocument $document,
    ): StreamedResponse {
        $organization = $this->organization($request);

        $this->applicationIn($organization->getKey(), $application);
        $this->authorize('view', $application);

        abort_unless((int) $document->visa_application_id === (int) $application->getKey(), 404);
        abort_unless(Storage::disk('local')->exists($document->file_path), 404);

        return Storage::disk('local')->download($document->file_path, $document->original_name);
    }

    public function reviewDocument(
        Request $request,
        VisaApplication $application,
        VisaApplicationDocument $document,
    ): JsonResponse {
        $organization = $this->organization($request);

        $this->applicationIn($organization->getKey(), $application);
        $this->authorize('review', $application);

        abort_unless((int) $document->visa_application_id === (int) $application->getKey(), 404);

        if (in_array($application->status, [
            VisaApplication::STATUS_APPROVED,
            VisaApplication::STATUS_REJECTED,
            VisaApplication::STATUS_CANCELLED,
        ], true)) {
            abort(422, 'A closed visa application cannot change its documents.');
        }

        $validated = $request->validate([
            'status' => ['required', Rule::in([
                VisaApplicationDocument::STATUS_ACCEPTED,
                VisaApplicationDocument::STATUS_REJECTED,
            ])],
            'rejection_reason' => ['required_if:status,rejected', 'nullable', 'string', 'max:500'],
        ]);

        $document = DB::transaction(function () use ($request, $document, $validated) {
            $locked = VisaApplicationDocument::query()->lockForUpdate()->findOrFail($document->getKey());

            $locked->forceFill([
                'status' => $validated['status'],
                'rejection_reason' => $validated['status'] === VisaApplicationDocument::STATUS_REJECTED
                    ? $validated['rejection_reason']
                    : null,
                'reviewed_by' => $request->user()->getKey(),
                'reviewed_at' => now(),
            ])->save();

            return $locked;
        });

        if ($document->status === VisaApplicationDocument::STATUS_REJECTED) {
            event(new VisaDocumentRejected($application, $document, (string) $document->rejection_reason));
        }

        return response()->json(['data' => [
            'id' => $document->id,
            'status' => $document->status,
            'rejection_reason' => $document->rejection_reason,
            'reviewed_at' => $document->reviewed_at?->toISOString(),
        ]]);
    }

    public function messages(Request $request, VisaApplication $application): JsonResponse
    {
        $organization = $this->organization($request);

        $this->applicationIn($organization->getKey(), $application);
        $this->authorize('message', $application);

        return response()->json(['data' => $application->messages()->with('sender:id,name')->get()->map(fn (VisaApplicationMessage $message) => [
            'id' => $message->id,
            'sender_type' => $message->sender_type,
            'sender' => $message->sender?->name,
            'body' => $message->body,
            'created_at' => $message->created_at?->toISOString(),
        ])]);
    }

    public function sendMessage(Request $request, VisaApplication $application): JsonResponse
    {
        $organization = $this->organization($request);

        $this->applicationIn($organization->getKey(), $application);
        $this->authorize('message', $application);

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:3000'],
        ]);

        $message = $application->messages()->create([
            'sender_id' => $request->user()->getKey(),
            'sender_type' => 'company',
            'body' => $validated['body'],
        ]);

        if ($application->user !== null) {
            $this->notifications->send(
                $application->user,
                'visa.message',
                'New message about your visa application',
                $application->offering?->country_code.' visa application',
                [
                    'visa_application_id' => $application->getKey(),
                    'target' => ['screen' => 'VisaApplication', 'id' => $application->getKey()],
                ],
            );
        }

        return response()->json(['data' => [
            'id' => $message->id,
            'sender_type' => $message->sender_type,
            'body' => $message->body,
            'created_at' => $message->created_at?->toISOString(),
        ]], 201);
    }

    private function applicationIn(int $organizationId, VisaApplication $application): void
    {
        abort_unless((int) $application->organization_id === $organizationId, 404);
    }
}
