<?php

namespace App\Services;

use App\Enums\VisaDocumentStatus;
use App\Enums\VisaRequestStatus;
use App\Models\User;
use App\Models\VisaDocument;
use App\Models\VisaRequest;
use App\Models\VisaType;
use App\Models\Customer;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * النسخة المصححة من VisaRequestService.php
 * يستبدل app/Services/VisaRequestService.php بالكامل.
 *
 * الإصلاح الرئيسي في create():
 *  - لو الشركة اختارت visa_type_id من الكتالوج، نربط الطلب بالنوع
 *    ونحسب amount من سعر النوع + commission_amount من عمولة الشريك.
 *  - نحفظ client_email و client_phone (كانوا بيتفقوا).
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
            $catalogType = null;
            $amount = null;
            $commissionAmount = null;

            // لو اختار نوع من الكتالوج → اربطه واحسب المبلغ
            if (! empty($data['visa_type_id'])) {
                $catalogType = VisaType::with('country')->find($data['visa_type_id']);

                if ($catalogType && $catalogType->is_active) {
                    $amount = (float) $catalogType->price;
                    $commissionAmount = round($amount * (float) $user->partner->commission_rate / 100, 2);

                    // لو country_code مش matched مع الكتالوج، خده من الكتالوج
                    $data['country_code'] = $catalogType->country?->code ?? $data['country_code'];
                }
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
    'visa_type_id' => $catalogType?->id,
    'visa_type' => $data['visa_type'],
    'validity_days' => $data['validity_days'] ?? $catalogType?->stay_days,
    'amount' => $amount,
    'commission_amount' => $commissionAmount,
    'status' => VisaRequestStatus::New,
]);

            // تهيئة المستندات المطلوبة
            foreach (VisaRequest::DOCUMENT_TYPES as $type => $meta) {
                $request->documents()->create([
                    'type' => $type,
                    'is_optional' => $meta['optional'],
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

        if (! isset(VisaRequest::DOCUMENT_TYPES[$type])) {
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
