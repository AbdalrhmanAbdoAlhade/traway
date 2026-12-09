<?php

namespace App\Services\Customer;

use App\Enums\VisaDocumentStatus;
use App\Enums\VisaRequestStatus;
use App\Models\Customer;
use App\Models\VisaCountry;
use App\Models\VisaDocument;
use App\Models\VisaRequest;
use App\Models\VisaType;
use App\Models\VisaTypeDocument;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * خدمة التأشيرات للعميل:
 *   - تصفح كتالوج التأشيرات (دول + أنواع + المستندات المطلوبة)
 *   - تفاصيل نوع تأشيرة + المستندات المطلوبة
 *   - تقديم طلب تأشيرة (draft + رفع مستندات + submit)
 *   - قائمة طلباتي
 *   - تفاصيل طلب + المستندات + حالتها
 *   - رفع مستند إضافي لطلب قائم
 *
 * علاقة الطلب بالعميل: عبر `client_email`.
 */
class CustomerVisaService
{
    // ===== 1) تصفّح الكتالوج =====

    /** قائمة دول التأشيرات النشطة + عدّ الأنواع لكل دولة */
       /** قائمة دول التأشيرات النشطة + عدّ الأنواع لكل دولة (مع فلتر المنطقة) */
    public function countries(?string $region = null): array
    {
        return VisaCountry::query()
            ->where('is_active', true)
            ->when($region, fn ($q, $r) => $q->where('region', $r))
            ->withCount(['types' => fn ($q) => $q->where('is_active', true)])
            ->orderBy('name')
            ->get()
            ->map(fn (VisaCountry $c) => [
                'id'           => $c->id,
                'code'         => $c->code,
                'name'         => $c->name,
                'region'       => $c->region,
                'region_label' => $this->regionLabel($c->region),
                'image'        => \App\Support\MediaUrl::public($c->image_path),
                'types_count'  => (int) $c->types_count,
            ])
            ->all();
    }

    /** أنواع التأشيرات لدولة معيّنة */
    public function typesByCountry(int $countryId): array
    {
        $country = VisaCountry::query()
            ->where('is_active', true)
            ->with(['types' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order')])
            ->find($countryId);

        if (! $country) {
            throw new ModelNotFoundException(__('messages.visa_country_not_found'));
        }

        return $country->types->map(fn (VisaType $t) => $this->formatTypeListItem($t))->all();
    }

    /** تفاصيل نوع تأشيرة + المستندات المطلوبة */
    public function showType(int $id): array
    {
        $type = VisaType::query()
            ->where('is_active', true)
            ->with([
                'country:id,code,name,region,image_path',
                'documents' => fn ($q) => $q->orderBy('sort_order'),
            ])
            ->find($id);

        if (! $type) {
            throw new ModelNotFoundException(__('messages.visa_type_not_found'));
        }

        return $this->formatTypeDetail($type);
    }

    // ===== 2) تقديم الطلبات =====

    /**
     * إنشاء طلب تأشيرة (Draft).
     * - يتحقق من وجود نوع التأشيرة.
     * - يحسب amount + commission_amount.
     * - يربط الطلب بالعميل عبر client_email + client_name + client_phone.
     * - الحالة الأولية: New (يحتاج رفع مستندات قبل submit).
     */

public function createRequest(Customer $customer, array $data): VisaRequest
{
    $type = VisaType::query()
        ->with('country')
        ->where('is_active', true)
        ->find($data['visa_type_id'] ?? null);

    $partnerId = $type?->country?->responsible_partner_id;

    if (! $type || ! $partnerId) {
        throw ValidationException::withMessages([
            'visa_type_id' => [__('messages.visa_type_not_found')],
        ]);
    }

    // Resolve traveler information
    $traveler = app(\App\Support\TravelerResolver::class)
        ->resolve(
            $customer,
            isset($data['traveler_id'])
                ? (int) $data['traveler_id']
                : null,
            ['name', 'phone', 'passport_number']
        );

    $travelerName = $traveler->full_name;
    $travelerPhone = $traveler->phone ?: $customer->phone;

    // Calculate amount and commission
    $amount = (float) $type->price;
    $commission = round($amount * 0.10, 2);

    return VisaRequest::create([
        'reference' => VisaRequest::generateReference(),
        'partner_id' => $partnerId,
        'customer_id' => $customer->id,

        'client_name' => $travelerName,
        'client_email' => $customer->email,
        'client_phone' => $travelerPhone,

        'country_code' => $type->country->code,
        'visa_type_id' => $type->id,
        'visa_type' => $type->code ?: 'tourist',
        'validity_days' => $type->stay_days,

        'amount' => $amount,
        'commission_amount' => $commission,

        'status' => VisaRequestStatus::New->value,
    ]);
}


    /**
     * رفع مستند لطلب قائم.
     *
     * العميل يقدر يبعت إما:
     *  - $fileContent + $originalName + $sizeBytes (ملف جديد مرفوع)، أو
     *  - $customerDocumentId (ID لمستند محفوظ مسبقاً في مكتبة العميل)
     *
     * في حالة customer_document_id:
     *  - بنقرأ الملف من disk `local` (private)
     *  - بنسخه لـ disk `public` تحت visa/{request_id}/
     *  - بنحفظ المسار الجديد في file_path + بنربط بـ customer_document_id
     *
     * نوع المستند لازم يكون ضمن قائمة المستندات المطلوبة للنوع.
     */
    public function uploadDocument(
        Customer $customer,
        int $requestId,
        string $type,
        ?string $fileContent,
        ?string $originalName,
        ?int $sizeBytes,
        ?int $customerDocumentId = null,
    ): VisaDocument {
        $request = $this->showRequest($customer, $requestId);

        if (! in_array($request->status, [VisaRequestStatus::New, VisaRequestStatus::Incomplete])) {
            throw ValidationException::withMessages([
                'request' => [__('messages.visa_upload_not_allowed')],
            ]);
        }

        // نوع المستند = كود المستند (مثل passport)، ونقبل الاسم القديم كـ fallback
        $requiredDoc = VisaTypeDocument::query()
            ->where('visa_type_id', $request->visa_type_id)
            ->where(fn ($q) => $q->where('code', $type)->orWhere('name', $type))
            ->first();

        if (! $requiredDoc) {
            throw ValidationException::withMessages([
                'type' => [__('messages.invalid_document_type')],
            ]);
        }

        $key = $this->documentKey($requiredDoc);

        // تحديد محتوى الملف + الاسم + الحجم + ربط بمستند العميل (إن وُجد)
        $linkedCustomerDocId = null;

        if ($customerDocumentId) {
            // حمّل المستند المحفوظ وتأكد إنه ملك للعميل ده
            $customerDoc = \App\Models\CustomerDocument::query()
                ->where('id', $customerDocumentId)
                ->where('customer_id', $customer->id)
                ->first();

            if (! $customerDoc) {
                throw ValidationException::withMessages([
                    'customer_document_id' => [__('messages.customer_document_not_found')],
                ]);
            }

            // اقرأ الملف من disk `local` (private)
            if (! Storage::disk('local')->exists($customerDoc->file_path)) {
                throw ValidationException::withMessages([
                    'customer_document_id' => [__('messages.customer_document_file_missing')],
                ]);
            }

            $fileContent = Storage::disk('local')->get($customerDoc->file_path);
            $originalName = $originalName ?? $customerDoc->title ?? basename($customerDoc->file_path);
            $sizeBytes = $sizeBytes ?? $customerDoc->size_bytes ?? strlen($fileContent);
            $linkedCustomerDocId = $customerDoc->id;
        } elseif ($fileContent === null) {
            // مفيش file ولا customer_document_id — مفروض الـ controller يمنع ده، بس نتأكد
            throw ValidationException::withMessages([
                'file' => [__('messages.visa_document_required')],
            ]);
        }

        $ext = pathinfo($originalName, PATHINFO_EXTENSION) ?: 'pdf';
        $path = "visa/{$request->id}/" . \Illuminate\Support\Str::slug($key, '_') . '-' . uniqid() . ".{$ext}";
        Storage::disk('public')->put($path, $fileContent);

        // لو فيه مستند سابق من نفس النوع، احذفه
        $existing = $request->documents()->where('type', $key)->first();
        if ($existing) {
            if ($existing->file_path && Storage::disk('public')->exists($existing->file_path)) {
                Storage::disk('public')->delete($existing->file_path);
            }
            $existing->delete();
        }

        return VisaDocument::create([
            'visa_request_id'       => $request->id,
            'customer_document_id'  => $linkedCustomerDocId,
            'type'                  => $key,
            'file_path'             => $path,
            'original_name'         => $originalName,
            'size_bytes'            => $sizeBytes,
            'is_optional'           => ! $requiredDoc->is_required,
            'status'                => VisaDocumentStatus::PendingReview->value,
        ])->fresh();
    }
    /** حذف مستند مرفوع (قبل التقديم فقط) */
    public function deleteDocument(Customer $customer, int $requestId, int $documentId): void
    {
        $request = $this->showRequest($customer, $requestId);

        if (! in_array($request->status, [VisaRequestStatus::New, VisaRequestStatus::Incomplete])) {
            throw ValidationException::withMessages([
                'request' => [__('messages.visa_upload_not_allowed')],
            ]);
        }

        $document = $request->documents()->find($documentId);

        if (! $document) {
            throw new ModelNotFoundException(__('messages.document_not_found'));
        }

        if ($document->file_path && Storage::disk('public')->exists($document->file_path)) {
            Storage::disk('public')->delete($document->file_path);
        }

        $document->delete();
    }
    /**
     * تقديم الطلب (submit) بعد رفع كل المستندات المطلوبة.
     * - يتحقق من رفع كل المستندات الإلزامية.
     * - يغيّر الحالة: New/Incomplete → ReadyForSubmission → Submitted.
     */
       public function submitRequest(Customer $customer, int $requestId): VisaRequest
    {
        $request = $this->showRequest($customer, $requestId);

        if (! in_array($request->status, [VisaRequestStatus::New, VisaRequestStatus::Incomplete, VisaRequestStatus::ReadyForSubmission])) {
            throw ValidationException::withMessages([
                'request' => [__('messages.visa_not_ready')],
            ]);
        }

        // تحقق من اكتمال المستندات الإلزامية (بالكود)
        $requiredDocs = VisaTypeDocument::query()
            ->where('visa_type_id', $request->visa_type_id)
            ->where('is_required', true)
            ->get()
            ->map(fn (VisaTypeDocument $d) => $this->documentKey($d))
            ->all();
        $uploadedTypes = $request->documents()->pluck('type')->all();
        $missing = array_diff($requiredDocs, $uploadedTypes);

        if (! empty($missing)) {
            throw ValidationException::withMessages([
                'documents' => [__('messages.visa_documents_missing', ['types' => implode(', ', $missing)])],
            ]);
        }

        $request->update([
            'status'       => VisaRequestStatus::Submitted->value,
            'submitted_at' => now(),
        ]);

        return $request->fresh(['type:id,name,price', 'documents']);
    }

    /** قائمة طلبات العميل */
    public function myRequests(Customer $customer, array $filters): LengthAwarePaginator
    {
        return $customer->visaRequests()
            ->with([
                'type:id,name,price,stay_days',
                'type.country:id,code,name',
                'partner:id,name,city',
            ])
            ->when($filters['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->when($filters['country'] ?? null, fn ($q, $c) => $q->where('country_code', $c))
            ->latest()
            ->paginate($filters['per_page'] ?? 15)
            ->through(fn (VisaRequest $r) => $this->formatRequestListItem($r));
    }

    /** تفاصيل طلب + المستندات */
    public function showRequest(Customer $customer, int $id): VisaRequest
    {
        $request = $customer->visaRequests()
            ->with([
                'type:id,name,price,stay_days,processing_days_min,processing_days_max,entries',
                'type.country:id,code,name',
                'type.documents' => fn ($q) => $q->orderBy('sort_order'),
                'documents',
                'partner:id,name,city',
            ])
            ->find($id);

        if (! $request) {
            throw new ModelNotFoundException(__('messages.visa_request_not_found'));
        }

        return $request;
    }

    // ===== Helpers =====
    /** المعرّف الذي يرسله الفرونت في حقل type: الكود، وللقديم الاسم */
    private function documentKey(VisaTypeDocument $d): string
    {
        return $d->code ?: $d->name;
    }

    private function regionLabel(?string $region): ?string
    {
        return match ($region) {
            'gulf'     => 'الخليج',
            'schengen' => 'شنغن',
            'asia'     => 'آسيا',
            default    => null,
        };
    }
    public function formatTypeListItem(VisaType $t): array
    {
        return [
            'id'                   => $t->id,
            'code'                 => $t->code,
            'name'                 => $t->name,
            'price'                => (float) $t->price,
            'stay_days'            => $t->stay_days ? (int) $t->stay_days : null,
            'validity_days'        => $t->stay_days ? (int) $t->stay_days : null,
            'validity_label'       => $t->stay_days ? $t->stay_days . ' يوم' : null,
            'processing_days_min'  => $t->processing_days_min ? (int) $t->processing_days_min : null,
            'processing_days_max'  => $t->processing_days_max ? (int) $t->processing_days_max : null,
            'entries'              => $t->entries,
            'summary'              => $t->summary(),
        ];
    }

      public function formatTypeDetail(VisaType $t): array
    {
        return array_merge($this->formatTypeListItem($t), [
            'country'    => $t->country ? [
                'id'           => $t->country->id,
                'code'         => $t->country->code,
                'name'         => $t->country->name,
                'region'       => $t->country->region,
                'region_label' => $this->regionLabel($t->country->region),
                'image'        => \App\Support\MediaUrl::public($t->country->image_path),
            ] : null,
            'documents'  => $t->relationLoaded('documents')
                ? $t->documents->map(fn (VisaTypeDocument $d) => [
                    'id'          => $d->id,
                    'code'        => $this->documentKey($d),
                    'name'        => $d->name,
                    'format'      => $d->format,
                    'is_required' => (bool) $d->is_required,
                    'sort_order'  => (int) $d->sort_order,
                ])->values()->all()
                : [],
        ]);
    }

    public function formatRequestListItem(VisaRequest $r): array
    {
        return [
            'id'            => $r->id,
            'reference'     => $r->reference,
            'country_code'  => $r->country_code,
            'type'          => $r->type ? [
                'id'    => $r->type->id,
                'name'  => $r->type->name,
                'price' => (float) $r->type->price,
            ] : null,
            'amount'        => (float) $r->amount,
            'status'        => $r->status->value,
            'status_label'  => $r->status->label(),
            'submitted_at'  => $r->submitted_at?->toIso8601String(),
            'created_at'    => $r->created_at?->toIso8601String(),
        ];
    }

       public function formatRequestDetail(VisaRequest $r): array
    {
        $requiredDocs = $r->type?->documents ?? collect();
        $required = $requiredDocs->map(fn ($d) => $this->documentKey($d))->all();
        $uploaded = $r->documents->pluck('type')->all();

        return array_merge($this->formatRequestListItem($r), [
            'client_name'           => $r->client_name,
            'client_phone'          => $r->client_phone,
            'validity_days'         => $r->validity_days ? (int) $r->validity_days : null,
            'commission_amount'     => (float) $r->commission_amount,
            'partner'               => $r->partner ? [
                'id'    => $r->partner->id,
                'name'  => $r->partner->name,
                'city'  => $r->partner->city,
                'phone' => null,
            ] : null,
            'required_documents'    => $requiredDocs->map(fn ($d) => [
                'code'        => $this->documentKey($d),
                'name'        => $d->name,
                'is_required' => (bool) $d->is_required,
                'uploaded'    => in_array($this->documentKey($d), $uploaded),
            ])->values()->all(),
            'documents'             => $r->relationLoaded('documents')
                ? $r->documents->map(fn (VisaDocument $d) => [
                    'id'                    => $d->id,
                    'type'                  => $d->type,
                    'label'                 => $d->label(),
                    'customer_document_id'  => $d->customer_document_id,
                    'file_url'              => $d->file_path ? \App\Support\MediaUrl::public($d->file_path) : null,
                    'original_name'         => $d->original_name,
                    'size_bytes'            => (int) $d->size_bytes,
                    'is_optional'           => (bool) $d->is_optional,
                    'status'                => $d->status->value,
                    'status_label'          => $d->status->label(),
                    'rejection_reason'      => $d->rejection_reason,
                    'reviewed_at'           => $d->reviewed_at?->toIso8601String(),
                ])->values()->all()
                : [],
            'progress'              => [
                'uploaded'  => count($uploaded),
                'required'  => count($required),
                'percent'   => count($required) > 0 ? (int) round(count(array_intersect($uploaded, $required)) / count($required) * 100) : 0,
                'missing'   => array_values(array_diff($required, $uploaded)),
            ],
        ]);
    }
}