<?php

namespace App\Services\Customer;

use App\Enums\VisaDocumentStatus;
use App\Enums\VisaRequestStatus;
use App\Models\Customer;
use App\Models\VisaCountry;
use App\Models\VisaDocument;
use App\Models\VisaOffering;
use App\Models\VisaOfferingDocument;
use App\Models\VisaRequest;
use App\Models\VisaType;
use App\Models\VisaTypeDocument;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use App\Enums\VisaType as VisaTypeEnum;

/**
 * خدمة التأشيرات للعميل:
 *   - تصفح كتالوج التأشيرات (دول + أنواع + عروض الشركات)
 *   - تقديم طلب على عرض شركة (draft + رفع مستندات + submit)
 *   - قائمة طلباتي / تفاصيل طلب / إلغاء طلب
 *
 * السعر والمستندات المطلوبة خاصة بعرض الشركة (visa_offerings).
 * الطلبات القديمة اللي من غير عرض بترجع لمستندات النوع.
 */
class CustomerVisaService
{
    // ===== 1) تصفّح الكتالوج =====

    /** قائمة دول التأشيرات النشطة + عدّ الأنواع المتاحة (اللي ليها عروض فعّالة) */
    public function countries(?string $region = null): array
    {
        return VisaCountry::query()
            ->where('is_active', true)
            ->when($region, fn ($q, $r) => $q->where('region', $r))
            ->withCount(['types' => fn ($q) => $q
                ->where('is_active', true)
                ->whereHas('offerings', fn ($o) => $o->where('is_active', true)),
            ])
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

    /** أنواع التأشيرات المتاحة لدولة (اللي ليها عرض فعّال على الأقل) + أقل سعر */
    public function typesByCountry(int $countryId): array
    {
        $country = VisaCountry::query()
            ->where('is_active', true)
            ->with(['types' => fn ($q) => $q
                ->where('is_active', true)
                ->whereHas('offerings', fn ($o) => $o->where('is_active', true))
                ->withMin(['offerings as min_price' => fn ($o) => $o->where('is_active', true)], 'price')
                ->orderBy('sort_order'),
            ])
            ->find($countryId);

        if (! $country) {
            throw new ModelNotFoundException(__('messages.visa_country_not_found'));
        }

        return $country->types->map(fn (VisaType $t) => $this->formatTypeListItem($t))->all();
    }

    /** تفاصيل نوع تأشيرة + عروض الشركات (السعر والمستندات لكل شركة) */
    public function showType(int $id): array
    {
        $type = VisaType::query()
            ->where('is_active', true)
            ->with([
                'country:id,code,name,name_ar,name_en,region,image_path',
                'offerings' => fn ($q) => $q
                    ->where('is_active', true)
                    ->with(['partner:id,name,name_ar,name_en,city,city_ar,city_en', 'documents'])
                    ->orderBy('price'),
            ])
            ->find($id);

        if (! $type) {
            throw new ModelNotFoundException(__('messages.visa_type_not_found'));
        }

        return $this->formatTypeDetail($type);
    }

    // ===== 2) تقديم الطلبات =====

    /**
     * إنشاء طلب تأشيرة (Draft) على عرض شركة.
     * السعر والشركة بيتحددوا من العرض. الحالة الأولية: New.
     */
    public function createRequest(Customer $customer, array $data): VisaRequest
{
    $offering = VisaOffering::query()
        ->with('type.country')
        ->where('is_active', true)
        ->whereHas('type', fn ($q) => $q
            ->where('is_active', true)
            ->whereHas('country', fn ($c) => $c->where('is_active', true)))
        ->find($data['visa_offering_id'] ?? null);

    if (! $offering) {
        throw ValidationException::withMessages([
            'visa_offering_id' => [__('messages.visa_offering_not_found')],
        ]);
    }

    $type = $offering->type;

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
    $amount = (float) $offering->price;
    $commission = round($amount * 0.10, 2);

    return VisaRequest::create([
        'reference' => VisaRequest::generateReference(),
        'partner_id' => $offering->partner_id,
        'customer_id' => $customer->id,

        'client_name' => $travelerName,
        'client_email' => $customer->email,
        'client_phone' => $travelerPhone,

        'country_code' => $type->country->code,
        'visa_type_id' => $type->id,
        'visa_offering_id' => $offering->id,
        'visa_type' => VisaTypeEnum::tryFrom((string) $type->code)?->value ?? VisaTypeEnum::Tourist->value,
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
     * نوع المستند لازم يكون ضمن مستندات عرض الشركة المطلوبة.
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

        // نوع المستند = كود المستند (مثل passport)، ونقبل الاسم كـ fallback
       $requiredDoc = $this->requiredDocumentsFor($request)
    ->first(fn ($d) => $this->documentMatchesType($d, $type));

if (! $requiredDoc) {
    throw ValidationException::withMessages([
        'type' => [__('messages.invalid_document_type')],
    ]);
}

$key = $this->documentKey($requiredDoc);

        // تحديد محتوى الملف + الاسم + الحجم + ربط بمستند العميل (إن وُجد)
        $linkedCustomerDocId = null;

        if ($customerDocumentId) {
            $customerDoc = \App\Models\CustomerDocument::query()
                ->where('id', $customerDocumentId)
                ->where('customer_id', $customer->id)
                ->first();

            if (! $customerDoc) {
                throw ValidationException::withMessages([
                    'customer_document_id' => [__('messages.customer_document_not_found')],
                ]);
            }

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
            throw ValidationException::withMessages([
                'file' => [__('messages.visa_document_required')],
            ]);
        }

        $ext = pathinfo($originalName, PATHINFO_EXTENSION) ?: 'pdf';
        $path = "visa/{$request->id}/" . \Illuminate\Support\Str::slug($key, '_') . '-' . uniqid() . ".{$ext}";
        Storage::disk('public')->put($path, $fileContent);

        // لو فيه مستند سابق من نفس النوع، احذفه
        $existing = $request->documents()
    ->whereIn('type', $this->documentAliases($requiredDoc))
    ->first();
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
     * تقديم الطلب (submit) بعد رفع كل المستندات الإلزامية الخاصة بعرض الشركة.
     */
    public function submitRequest(Customer $customer, int $requestId): VisaRequest
    {
        $request = $this->showRequest($customer, $requestId);

        if (! in_array($request->status, [VisaRequestStatus::New, VisaRequestStatus::Incomplete, VisaRequestStatus::ReadyForSubmission])) {
            throw ValidationException::withMessages([
                'request' => [__('messages.visa_not_ready')],
            ]);
        }

  $requiredDocs = $this->requiredDocumentsFor($request)
    ->where('is_required', true);

$uploadedTypes = $request->documents()->pluck('type')->all();

$missing = $requiredDocs
    ->filter(fn ($d) => ! $this->documentIsUploaded($d, $uploadedTypes))
    ->map(fn ($d) => $this->documentKey($d))
    ->values()
    ->all();

        if (! empty($missing)) {
            throw ValidationException::withMessages([
                'documents' => [__('messages.visa_documents_missing', ['types' => implode(', ', $missing)])],
            ]);
        }

        $request->update([
            'status'       => VisaRequestStatus::Submitted->value,
            'submitted_at' => now(),
        ]);

        return $request->fresh(['type:id,name,name_ar,name_en,price', 'documents']);
    }

    /**
     * إلغاء طلب تأشيرة بواسطة العميل.
     * مسموح قبل القبول/الرفض فقط.
     */
    public function cancelRequest(Customer $customer, int $requestId): VisaRequest
    {
        return DB::transaction(function () use ($customer, $requestId) {
            $request = $customer->visaRequests()
                ->where('id', $requestId)
                ->lockForUpdate()
                ->first();

            if (! $request) {
                throw new ModelNotFoundException(__('messages.visa_request_not_found'));
            }

            if (! $request->status->isCancellableByCustomer()) {
                throw ValidationException::withMessages([
                    'request' => [__('messages.visa_cancel_not_allowed')],
                ]);
            }

            $request->update([
                'status' => VisaRequestStatus::Cancelled->value,
            ]);

            return $request->fresh(['type:id,name,name_ar,name_en,price', 'documents']);
        });
    }

    /** قائمة طلبات العميل */
    public function myRequests(Customer $customer, array $filters): LengthAwarePaginator
    {
        return $customer->visaRequests()
            ->with([
                'type:id,name,name_ar,name_en,price,stay_days',
                'type.country:id,code,name,name_ar,name_en',
                'partner:id,name,name_ar,name_en,city,city_ar,city_en',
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
                'type:id,name,name_ar,name_en,price,stay_days,processing_days_min,processing_days_max,entries',
                'type.country:id,code,name,name_ar,name_en',
                'documents',
                'partner:id,name,name_ar,name_en,city,city_ar,city_en',
            ])
            ->find($id);

        if (! $request) {
            throw new ModelNotFoundException(__('messages.visa_request_not_found'));
        }

        return $request;
    }

    // ===== Helpers =====

    /**
     * المستندات المطلوبة للطلب: مستندات عرض الشركة،
     * وللطلبات القديمة (من غير عرض) مستندات النوع.
     */
    private function requiredDocumentsFor(VisaRequest $request): Collection
    {
        if ($request->visa_offering_id) {
            return VisaOfferingDocument::query()
                ->where('visa_offering_id', $request->visa_offering_id)
                ->orderBy('sort_order')
                ->get();
        }

        return VisaTypeDocument::query()
            ->where('visa_type_id', $request->visa_type_id)
            ->orderBy('sort_order')
            ->get();
    }

    /**
 * مفتاح ثابت للمستند لا يتأثر بلغة التطبيق.
 */
private function documentKey(VisaTypeDocument|VisaOfferingDocument $d): string
{
    return $d->code
        ?: $d->getRawOriginal('name_ar')
        ?: $d->getRawOriginal('name');
}

/**
 * جميع القيم المقبولة للمستند، بما فيها أسماء البيانات القديمة.
 */
private function documentAliases(
    VisaTypeDocument|VisaOfferingDocument $d
): array {
    return array_values(array_unique(array_filter([
        $d->code,
        $d->getRawOriginal('name'),
        $d->getRawOriginal('name_ar'),
        $d->getRawOriginal('name_en'),
    ], fn ($value) => is_string($value) && $value !== '')));
}

/**
 * مطابقة قيمة type القادمة من التطبيق.
 */
private function documentMatchesType(
    VisaTypeDocument|VisaOfferingDocument $d,
    string $type
): bool {
    return in_array($type, $this->documentAliases($d), true);
}

/**
 * التأكد من أن المستند مرفوع سواء بالمفتاح الجديد أو بالاسم القديم.
 */
private function documentIsUploaded(
    VisaTypeDocument|VisaOfferingDocument $d,
    array $uploadedTypes
): bool {
    return count(array_intersect(
        $this->documentAliases($d),
        $uploadedTypes
    )) > 0;
}
    private function regionLabel(?string $region): ?string
    {
        $ar = app()->getLocale() === 'ar';

        return match ($region) {
            'gulf'     => $ar ? 'الخليج' : 'Gulf',
            'schengen' => $ar ? 'شنغن' : 'Schengen',
            'asia'     => $ar ? 'آسيا' : 'Asia',
            default    => null,
        };
    }

    public function formatTypeListItem(VisaType $t): array
    {
        return [
            'id'                   => $t->id,
            'code'                 => $t->code,
            'name'                 => $t->name,
            'price'                => (float) ($t->min_price ?? $t->price),
            'price_from'           => $t->min_price !== null ? (float) $t->min_price : null,
            'stay_days'            => $t->stay_days ? (int) $t->stay_days : null,
            'validity_days'        => $t->stay_days ? (int) $t->stay_days : null,
            'validity_label'       => $t->stay_days
                ? ($t->stay_days . ' ' . (app()->getLocale() === 'ar' ? 'يوم' : 'days'))
                : null,
            'name_i18n'            => $t->bilingualRaw('name'),
            'processing_days_min'  => $t->processing_days_min ? (int) $t->processing_days_min : null,
            'processing_days_max'  => $t->processing_days_max ? (int) $t->processing_days_max : null,
            'entries'              => $t->entries,
            'summary'              => $t->summary(),
        ];
    }

    public function formatTypeDetail(VisaType $t): array
    {
        return array_merge($this->formatTypeListItem($t), [
            'country'   => $t->country ? [
                'id'           => $t->country->id,
                'code'         => $t->country->code,
                'name'         => $t->country->name,
                'region'       => $t->country->region,
                'region_label' => $this->regionLabel($t->country->region),
                'image'        => \App\Support\MediaUrl::public($t->country->image_path),
            ] : null,
            'offerings' => $t->relationLoaded('offerings')
                ? $t->offerings->map(fn (VisaOffering $o) => $this->formatOffering($o))->values()->all()
                : [],
        ]);
    }

    private function formatOffering(VisaOffering $o): array
    {
        return [
            'id'                  => $o->id,
            'price'               => (float) $o->price,
            'processing_days_min' => $o->processing_days_min ? (int) $o->processing_days_min : null,
            'processing_days_max' => $o->processing_days_max ? (int) $o->processing_days_max : null,
            'partner'             => $o->partner ? [
                'id'   => $o->partner->id,
                'name' => $o->partner->name,
                'city' => $o->partner->city,
            ] : null,
            'documents'           => $o->documents->map(fn (VisaOfferingDocument $d) => [
                'id'          => $d->id,
                'code'        => $this->documentKey($d),
                'name'        => $d->name,
                'name_i18n'   => $d->bilingualRaw('name'),
                'format'      => $d->format,
                'is_required' => (bool) $d->is_required,
                'sort_order'  => (int) $d->sort_order,
            ])->values()->all(),
        ];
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
                'price' => (float) $r->amount,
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
    $requiredDocs = $this->requiredDocumentsFor($r);

    // المستندات الإلزامية فقط لحساب التقدم والنواقص
    $requiredOnly = $requiredDocs
        ->filter(fn ($d) => (bool) $d->is_required)
        ->values();

    $uploaded = $r->documents->pluck('type')->all();

    $uploadedRequiredCount = $requiredOnly
        ->filter(fn ($d) => $this->documentIsUploaded($d, $uploaded))
        ->count();

    $requiredCount = $requiredOnly->count();

    return array_merge($this->formatRequestListItem($r), [
        'client_name' => $r->client_name,
        'client_phone' => $r->client_phone,
        'validity_days' => $r->validity_days
            ? (int) $r->validity_days
            : null,
        'commission_amount' => (float) $r->commission_amount,

        'partner' => $r->partner ? [
            'id' => $r->partner->id,
            'name' => $r->partner->name,
            'city' => $r->partner->city,
            'phone' => null,
        ] : null,

        'required_documents' => $requiredDocs->map(fn ($d) => [
            'code' => $this->documentKey($d),
            'name' => $d->name,
            'name_i18n' => $d->bilingualRaw('name'),
            'is_required' => (bool) $d->is_required,
            'uploaded' => $this->documentIsUploaded($d, $uploaded),
        ])->values()->all(),

        'documents' => $r->relationLoaded('documents')
            ? $r->documents->map(fn (VisaDocument $d) => [
                'id' => $d->id,
                'type' => $d->type,
                'label' => $d->label(),
                'customer_document_id' => $d->customer_document_id,
                'file_url' => $d->file_path
                    ? \App\Support\MediaUrl::public($d->file_path)
                    : null,
                'original_name' => $d->original_name,
                'size_bytes' => (int) $d->size_bytes,
                'is_optional' => (bool) $d->is_optional,
                'status' => $d->status->value,
                'status_label' => $d->status->label(),
                'rejection_reason' => $d->rejection_reason,
                'reviewed_at' => $d->reviewed_at?->toIso8601String(),
            ])->values()->all()
            : [],

        'progress' => [
            'uploaded' => $uploadedRequiredCount,
            'required' => $requiredCount,
            'percent' => $requiredCount > 0
                ? (int) round(
                    $uploadedRequiredCount / $requiredCount * 100
                )
                : 0,
            'missing' => $requiredOnly
                ->filter(fn ($d) => ! $this->documentIsUploaded($d, $uploaded))
                ->map(fn ($d) => $this->documentKey($d))
                ->values()
                ->all(),
        ],
    ]);
}

}