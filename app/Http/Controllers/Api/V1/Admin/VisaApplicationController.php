<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Events\Visa\VisaDocumentRejected;
use App\Http\Controllers\Controller;
use App\Http\Resources\VisaApplicationResource;
use App\Models\VisaApplication;
use App\Models\VisaApplicationDocument;
use App\Services\Support\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Platform visa desk. Partners may validate documents, but the final decision
 * is platform-only (DEC-07).
 */
class VisaApplicationController extends Controller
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

    public function __construct(
        private readonly NotificationService $notifications) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'status' => ['sometimes', Rule::in(self::STATUSES)],
            'assigned_membership_id' => ['sometimes', 'integer', 'exists:memberships,id'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $query = VisaApplication::query()
            ->with(['user:id,name,email', 'offering:id,country_code,visa_type,name', 'booking:id,reference,status'])
            ->latest('id');

        if (! empty($validated['status'])) {
            $query->where('status', $validated['status']);
        }

        if (! empty($validated['assigned_membership_id'])) {
            $query->where('assigned_membership_id', (int) $validated['assigned_membership_id']);
        }

        return VisaApplicationResource::collection($query->paginate($validated['per_page'] ?? 20));
    }

    public function show(VisaApplication $application): VisaApplicationResource
    {
        return new VisaApplicationResource($application->load([
            'user:id,name,email',
            'offering.documents',
            'booking:id,reference,status,total_cents',
            'documents',
            'statusHistories',
        ]));
    }

    public function downloadDocument(
        Request $request,
        VisaApplication $application,
        VisaApplicationDocument $document,
    ): StreamedResponse {
        $this->authorize('view', $application);

        abort_unless((int) $document->visa_application_id === (int) $application->getKey(), 404);
        abort_unless(Storage::disk('local')->exists($document->file_path), 404);

        return Storage::disk('local')->download($document->file_path, $document->original_name);
    }

    public function assign(Request $request, VisaApplication $application): VisaApplicationResource
    {
        $validated = $request->validate([
            'membership_id' => ['required', 'integer', 'exists:memberships,id'],
        ]);

        $application->forceFill([
            'assigned_membership_id' => (int) $validated['membership_id'],
        ])->save();

        return new VisaApplicationResource($application->refresh());
    }

    public function startReview(Request $request, VisaApplication $application): VisaApplicationResource
    {
        return $this->transition($request, $application, VisaApplication::STATUS_UNDER_REVIEW);
    }

    public function startProcessing(Request $request, VisaApplication $application): VisaApplicationResource
    {
        return $this->transition($request, $application, VisaApplication::STATUS_PROCESSING);
    }

    public function requestDocuments(Request $request, VisaApplication $application): VisaApplicationResource
    {
        $validated = $request->validate([
            'note' => ['required', 'string', 'min:3', 'max:1000'],
        ]);

        $application = $this->transition(
            $request,
            $application,
            VisaApplication::STATUS_DOCUMENTS_REQUIRED,
            $validated['note'],
        );

        $this->notifications->send(
            $application->user,
            'visa.documents_required',
            'Additional documents required',
            $validated['note'],
            ['visa_application_id' => $application->id],
        );

        return new VisaApplicationResource($application);
    }

    public function reviewDocument(Request $request, VisaApplication $application, VisaApplicationDocument $document): JsonResponse
    {
        abort_unless((int) $document->visa_application_id === (int) $application->getKey(), 404);

        $validated = $request->validate([
            'status' => ['required', Rule::in([VisaApplicationDocument::STATUS_ACCEPTED, VisaApplicationDocument::STATUS_REJECTED])],
            'rejection_reason' => ['required_if:status,rejected', 'nullable', 'string', 'max:500'],
        ]);

        $document->forceFill([
            'status' => $validated['status'],
            'rejection_reason' => $validated['status'] === VisaApplicationDocument::STATUS_REJECTED
                ? $validated['rejection_reason']
                : null,
            'reviewed_by' => $request->user()->getKey(),
            'reviewed_at' => now(),
        ])->save();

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

    public function approve(Request $request, VisaApplication $application): VisaApplicationResource
    {
        $validated = $request->validate([
            'visa_valid_from' => ['nullable', 'date'],
            'visa_valid_until' => ['nullable', 'date', 'after_or_equal:visa_valid_from'],
        ]);

        return DB::transaction(function () use ($request, $application, $validated) {
            $locked = VisaApplication::query()->lockForUpdate()->findOrFail($application->getKey());

            $this->assertDecidable($locked);

            $from = $locked->status;

            $locked->forceFill([
                'status' => VisaApplication::STATUS_APPROVED,
                'visa_valid_from' => $validated['visa_valid_from'] ?? null,
                'visa_valid_until' => $validated['visa_valid_until'] ?? null,
                'rejection_reason' => null,
                'decided_by' => $request->user()->getKey(),
                'decided_at' => now(),
            ])->save();

            $locked->statusHistories()->create([
                'from_status' => $from,
                'to_status' => VisaApplication::STATUS_APPROVED,
                'actor_user_id' => $request->user()->getKey(),
                'note' => 'Visa application approved',
            ]);

            $this->notifications->send(
                $locked->user,
                'visa.approved',
                'Visa application approved',
                'Your visa application has been approved.',
                ['visa_application_id' => $locked->id],
            );

            return new VisaApplicationResource($locked->refresh());
        });
    }

    public function reject(Request $request, VisaApplication $application): VisaApplicationResource
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:1000'],
        ]);

        return DB::transaction(function () use ($request, $application, $validated) {
            $locked = VisaApplication::query()->lockForUpdate()->findOrFail($application->getKey());

            $this->assertDecidable($locked);

            $from = $locked->status;

            $locked->forceFill([
                'status' => VisaApplication::STATUS_REJECTED,
                'rejection_reason' => $validated['reason'],
                'decided_by' => $request->user()->getKey(),
                'decided_at' => now(),
            ])->save();

            $locked->statusHistories()->create([
                'from_status' => $from,
                'to_status' => VisaApplication::STATUS_REJECTED,
                'actor_user_id' => $request->user()->getKey(),
                'note' => $validated['reason'],
            ]);

            $this->notifications->send(
                $locked->user,
                'visa.rejected',
                'Visa application rejected',
                $validated['reason'],
                ['visa_application_id' => $locked->id],
            );

            return new VisaApplicationResource($locked->refresh());
        });
    }

    private function transition(
        Request $request,
        VisaApplication $application,
        string $to,
        ?string $note = null,
    ): VisaApplication {
        return DB::transaction(function () use ($request, $application, $to, $note) {
            $locked = VisaApplication::query()->lockForUpdate()->findOrFail($application->getKey());

            if (in_array($locked->status, [
                VisaApplication::STATUS_APPROVED,
                VisaApplication::STATUS_REJECTED,
                VisaApplication::STATUS_CANCELLED,
            ], true)) {
                abort(422, 'A closed visa application cannot change status.');
            }

            $from = $locked->status;

            $locked->forceFill(['status' => $to])->save();

            $locked->statusHistories()->create([
                'from_status' => $from,
                'to_status' => $to,
                'actor_user_id' => $request->user()->getKey(),
                'note' => $note,
            ]);

            return $locked->refresh();
        });
    }

    private function assertDecidable(VisaApplication $application): void
    {
        if (in_array($application->status, [
            VisaApplication::STATUS_APPROVED,
            VisaApplication::STATUS_REJECTED,
            VisaApplication::STATUS_CANCELLED,
        ], true)) {
            abort(422, 'This application has already been decided or withdrawn.');
        }
    }
}
