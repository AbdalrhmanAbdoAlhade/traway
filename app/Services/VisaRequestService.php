<?php

namespace App\Services;

use App\Enums\VisaDocumentStatus;
use App\Enums\VisaRequestStatus;
use App\Enums\VisaType as VisaTypeEnum;
use App\Models\Customer;
use App\Models\User;
use App\Models\VisaDocument;
use App\Models\VisaOffering;
use App\Models\VisaOfferingDocument;
use App\Models\VisaRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * طلبات التأشيرات من جهة الشركة.
 * السعر والمستندات المطلوبة بيتحددوا من عرض الشركة (visa_offerings)،
 * ولو الطلب يدوي (من غير نوع من الكتالوج) بنستخدم المستندات الثابتة.
 */
class VisaRequestService
{
    public function __construct(private readonly ActivityLogger $activityLogger)
    {
    }

    public function list(User $user, array $filters): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        return VisaRequest::query()
            ->where('partner_id', $user->partner_id)
            ->with(['documents', 'type'])
            ->when($filters['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->when($filters['country'] ?? null, fn ($q, $c) => $q->where('country_code', $c))
            ->when($filters['q'] ?? null, fn ($q, $s) => $q->where(function ($sub) use ($s) {
                $sub->where('client_name', 'like', "%{$s}%")
                    ->orWhere('reference', 'like', "%{$s}%");
            }))
            ->latest()
            ->paginate($filters['per_page'] ?? 15);
    }

    public function create(User $user, array $data): VisaRequest
    {
        return DB::transaction(function () use ($user, $data) {
            $offering = $this->resolveOffering($user, $data);
            $type = $offering?->type;

            $amount = null;
            $commissionAmount = null;

            if ($offering) {
                $amount = (float) $offering->price;
                $commissionAmount = round($amount * (float) $user->partner->commission_rate / 100, 2);

                $data['country_code'] = $type->country->code;
                $data['visa_type'] = $data['visa_type']
                    ?? (VisaTypeEnum::tryFrom((string) $type->code)?->value ?? 'tourist');
            }

            $request = VisaRequest::create([
                'reference' => VisaRequest::generateReference(),
                'partner_id' => $user->partner_id,
                'customer_id' => ! empty($data['client_email'])
                    ? Customer::where('email', $data['client_email'])->value('id')
                    : null,
                'client_name' => $data['client_name'],
                'client_email' => $data['client_email'] ?? null,
                'client_phone' => $data['client_phone'] ?? null,
                'country_code' => $data['country_code'],
                'visa_type_id' => $offering?->visa_type_id,
                'visa_offering_id' => $offering?->id,
                'visa_type' => $data['visa_type'],
                'validity_days' => $data['validity_days'] ?? $type?->stay_days,
                'amount' => $amount,
                'commission_amount' => $commissionAmount,
                'status' => VisaRequestStatus::New,
            ]);

            // تهيئة المستندات المطلوبة: من عرض الشركة، أو الثابتة للطلب اليدوي
            $documents = $offering
                ? $offering->documents->map(fn ($d) => [
                    'type' => $d->code ?: $d->name,
                    'optional' => ! $d->is_required,
                ])
                : collect(VisaRequest::DOCUMENT_TYPES)->map(fn ($meta, $key) => [
                    'type' => $key,
                    'optional' => $meta['optional'],
                ])->values();

            foreach ($documents as $doc) {
                $request->documents()->create([
                    'type' => $doc['type'],
                    'is_optional' => $doc['optional'],
                    'status' => VisaDocumentStatus::NotUploaded,
                ]);
            }

            $this->activityLogger->log($user, 'visas', 'created', "أضاف طلب تأشيرة «{$request->reference}» باسم {$request->client_name}", $request);

            return $request->load(['documents', 'type']);
        });
    }

    public function uploadDocument(User $user, VisaRequest $request, string $type, UploadedFile $file): VisaDocument
    {
        $this->ensureSamePartner($user, $request);

        if (! in_array($type, $this->allowedDocumentTypes($request), true)) {
            throw ValidationException::withMessages(['type' => __('messages.invalid_document_type')]);
        }

        $document = $request->documents()->firstOrNew(['type' => $type]);
        $document->fill([
            'file_path' => $file->store("visa-docs/{$request->id}", 'public'),
            'original_name' => $file->getClientOriginalName(),
            'size_bytes' => $file->getSize(),
            'status' => VisaDocumentStatus::PendingReview,
            'rejection_reason' => null,
            'reviewed_by' => null,
            'reviewed_at' => null,
        ])->save();

        $this->recalculateStatus($request);

        return $document->refresh();
    }

    public function reviewDocument(User $user, VisaDocument $document, string $decision, ?string $reason = null): VisaDocument
    {
        $request = $document->request;
        $this->ensureSamePartner($user, $request);

        if ($document->status === VisaDocumentStatus::Approved || $document->status === VisaDocumentStatus::Rejected) {
            throw ValidationException::withMessages(['document' => __('messages.document_already_reviewed')]);
        }

        $document->update([
            'status' => $decision === 'approve' ? VisaDocumentStatus::Approved : VisaDocumentStatus::Rejected,
            'rejection_reason' => $decision === 'reject' ? $reason : null,
            'reviewed_by' => $user->id,
            'reviewed_at' => now(),
        ]);

        $this->recalculateStatus($request);
        $this->activityLogger->log($user, 'visas', 'document_reviewed', "راجع مستند «{$document->label()}» في طلب {$request->reference}", $request);

        return $document->refresh();
    }

    public function submit(User $user, VisaRequest $request): VisaRequest
    {
        $this->ensureSamePartner($user, $request);

        // الطلب الذي سبق إرساله يظل ناجحًا عند إعادة نفس الطلب.
        // لا نعيد تغيير الحالة أو تاريخ التقديم.
        if ($request->status === VisaRequestStatus::Submitted) {
            return $request->fresh();
        }

        if ($request->status !== VisaRequestStatus::ReadyForSubmission) {
            throw ValidationException::withMessages([
                'status' => [__('messages.visa_not_ready')],
            ]);
        }

        $request->update([
            'status' => VisaRequestStatus::Submitted,
            'submitted_at' => now(),
        ]);

        return $request->fresh();
    }

    /**
     * عرض الشركة المطلوب للطلب:
     *  - visa_offering_id: عرض الشركة نفسها
     *  - visa_type_id فقط: عرض الشركة لنفس النوع
     *  - غير كده: طلب يدوي (null)
     */
    private function resolveOffering(User $user, array $data): ?VisaOffering
    {
        if (empty($data['visa_offering_id']) && empty($data['visa_type_id'])) {
            return null;
        }

        $offering = VisaOffering::query()
            ->with(['type.country', 'documents'])
            ->where('partner_id', $user->partner_id)
            ->where('is_active', true)
            ->whereHas('type', fn ($q) => $q->where('is_active', true))
            ->when(
                $data['visa_offering_id'] ?? null,
                fn ($q, $id) => $q->whereKey($id),
                fn ($q) => $q->where('visa_type_id', $data['visa_type_id'])
            )
            ->first();

        if (! $offering) {
            throw ValidationException::withMessages([
                'visa_offering_id' => [__('messages.visa_offering_required')],
            ]);
        }

        return $offering;
    }

    /** أنواع المستندات المسموح رفعها لطلب: مستندات العرض (أو الثابتة) + اللي موجود فعلاً على الطلب */
    private function allowedDocumentTypes(VisaRequest $request): array
    {
        $base = $request->visa_offering_id
            ? VisaOfferingDocument::query()
                ->where('visa_offering_id', $request->visa_offering_id)
                ->get()
                ->map(fn ($d) => $d->code ?: $d->name)
                ->all()
            : array_keys(VisaRequest::DOCUMENT_TYPES);

        return array_values(array_unique(array_merge(
            $base,
            $request->documents()->pluck('type')->all()
        )));
    }

    private function recalculateStatus(VisaRequest $request): void
    {
        if (in_array($request->status, [VisaRequestStatus::Submitted, VisaRequestStatus::Approved, VisaRequestStatus::Rejected], true)) {
            return;
        }

        $docs = $request->documents()->get();
        $mandatory = $docs->where('is_optional', false);

        $hasRejected = $docs->contains(fn ($d) => $d->status === VisaDocumentStatus::Rejected);
        $missing = $mandatory->contains(fn ($d) => $d->status === VisaDocumentStatus::NotUploaded);
        $pending = $docs->contains(fn ($d) => $d->status === VisaDocumentStatus::PendingReview);

        $status = match (true) {
            $hasRejected || $missing => VisaRequestStatus::Incomplete,
            $pending => VisaRequestStatus::New,
            default => VisaRequestStatus::ReadyForSubmission,
        };

        $request->update(['status' => $status]);
    }

    private function ensureSamePartner(User $user, VisaRequest $request): void
    {
        if ($request->partner_id !== $user->partner_id) {
            abort(403);
        }
    }
}