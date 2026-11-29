<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Models\VisaApplication;
use App\Models\VisaApplicationDocument;
use App\Services\Support\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class VisaController extends Controller
{
    public function __construct(
        private readonly NotificationService $notifications) {}

    public function index(Request $request): JsonResponse
    {
        $applications = VisaApplication::query()
            ->where('user_id', $request->user()->getKey())
            ->with(['offering', 'booking:id,reference,status', 'documents'])
            ->latest('id')
            ->paginate(min(max((int) $request->integer('per_page', 20), 1), 100));

        return response()->json($applications);
    }

    public function show(Request $request, VisaApplication $application): JsonResponse
    {
        $this->authorizeOwner($request, $application);

        return response()->json([
            'data' => $application->load([
                'offering.documents',
                'booking:id,reference,status',
                'documents.requirement',
                'statusHistories',
            ]),
        ]);
    }

    /**
     * Upload a supporting document for one required offering document. It is
     * `pending` until a reviewer accepts it.
     */
    public function uploadDocument(Request $request, VisaApplication $application): JsonResponse
    {
        $this->authorizeOwner($request, $application);

        if (in_array($application->status, [
            VisaApplication::STATUS_APPROVED,
            VisaApplication::STATUS_REJECTED,
            VisaApplication::STATUS_CANCELLED,
        ], true)) {
            throw new BusinessRuleException('This application no longer accepts documents.');
        }

        $validated = $request->validate([
            'file' => ['required', 'file', 'max:'.(int) config('traway.uploads.max_kb', 10240),
                'mimes:'.implode(',', (array) config('traway.uploads.document_mimes', ['pdf', 'jpg', 'jpeg', 'png']))],
            'visa_offering_document_id' => ['required', 'integer', 'exists:visa_offering_documents,id'],
        ]);

        $requirementId = (int) $validated['visa_offering_document_id'];

        $belongsToOffering = $application->offering()
            ->whereHas('documents', fn ($query) => $query->whereKey($requirementId))
            ->exists();

        if (! $belongsToOffering) {
            throw new BusinessRuleException('The selected document requirement does not belong to this visa offering.');
        }

        $file = $validated['file'];
        $path = $file->store('visa-documents/'.$application->getKey(), 'local');

        $document = DB::transaction(function () use ($request, $application, $file, $path, $requirementId) {
            $locked = VisaApplication::query()->lockForUpdate()->findOrFail($application->getKey());

            $document = VisaApplicationDocument::create([
                'visa_application_id' => $locked->getKey(),
                'visa_offering_document_id' => $requirementId,
                'file_path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getClientMimeType(),
                'size_bytes' => $file->getSize(),
                'status' => VisaApplicationDocument::STATUS_PENDING,
            ]);

            if ($locked->status === VisaApplication::STATUS_DOCUMENTS_REQUIRED) {
                $locked->forceFill(['status' => VisaApplication::STATUS_UNDER_REVIEW])->save();

                $locked->statusHistories()->create([
                    'from_status' => VisaApplication::STATUS_DOCUMENTS_REQUIRED,
                    'to_status' => VisaApplication::STATUS_UNDER_REVIEW,
                    'actor_user_id' => $request->user()->getKey(),
                    'note' => 'Customer uploaded the requested documents',
                ]);
            }

            return $document;
        });

        return response()->json(['data' => $document], 201);
    }

    /**
     * Remove a document that has not been accepted yet, so it can be replaced.
     */
    public function destroyDocument(Request $request, VisaApplication $application, VisaApplicationDocument $document): JsonResponse
    {
        $this->authorizeOwner($request, $application);

        abort_unless((int) $document->visa_application_id === (int) $application->getKey(), 404);

        if ($document->status === VisaApplicationDocument::STATUS_ACCEPTED) {
            throw new BusinessRuleException('An accepted document cannot be removed.');
        }

        if (in_array($application->status, [VisaApplication::STATUS_APPROVED, VisaApplication::STATUS_REJECTED], true)) {
            throw new BusinessRuleException('A decided application cannot change its documents.');
        }

        Storage::disk('local')->delete($document->file_path);

        $document->delete();

        return response()->json(null, 204);
    }

    /**
     * Withdraw an application before the visa desk starts processing it. The
     * visa fee is not refunded automatically; finance handles any exception.
     */
    public function cancel(Request $request, VisaApplication $application): JsonResponse
    {
        $this->authorizeOwner($request, $application);

        $application = DB::transaction(function () use ($request, $application) {
            $locked = VisaApplication::query()->lockForUpdate()->findOrFail($application->getKey());

            if (! in_array($locked->status, [
                VisaApplication::STATUS_SUBMITTED,
                VisaApplication::STATUS_UNDER_REVIEW,
                VisaApplication::STATUS_DOCUMENTS_REQUIRED,
            ], true)) {
                throw new BusinessRuleException('A visa application can only be withdrawn before processing starts.');
            }

            $from = $locked->status;

            $locked->forceFill(['status' => VisaApplication::STATUS_CANCELLED])->save();

            $locked->statusHistories()->create([
                'from_status' => $from,
                'to_status' => VisaApplication::STATUS_CANCELLED,
                'actor_user_id' => $request->user()->getKey(),
                'note' => 'Withdrawn by the customer',
            ]);

            return $locked->refresh();
        });

        $this->notifications->send(
            $request->user(),
            'visa.cancelled',
            'Visa application withdrawn',
            'Your visa application has been withdrawn.',
            ['visa_application_id' => $application->id],
        );

        return response()->json(['data' => $application->load('statusHistories')]);
    }

    private function authorizeOwner(Request $request, VisaApplication $application): void
    {
        abort_unless((int) $application->user_id === (int) $request->user()->getKey(), 404);
    }
}
