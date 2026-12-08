<?php

namespace App\Services\Customer;

use App\Models\Customer;
use App\Models\CustomerDocument;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * خدمة المستندات المحفوظة للعميل:
 *  - قائمة المستندات (فلترة بالنوع)
 *  - رفع/تحديث مستند (لو type = 'passport_photo' أو 'personal_photo' بيستبدل القديم بدل ما يكرر)
 *  - عرض/تنزيل مستند
 *  - حذف مستند
 *
 * المستندات تُخزَّن في disk `private` لمنع الوصول المباشر من URL.
 */
class CustomerDocumentService
{
    /**
     * المستندات تُخزَّن في disk `local` (= storage/app/private)
     * بحيث لا تكون متاحة من URL مباشر — فقط عبر temporaryUrl الموقّت.
     */
    private const DISK = 'local';

    /** كل أنواع المستندات المسموح بها */
    public const ALLOWED_TYPES = [
        CustomerDocument::TYPE_PASSPORT_PHOTO,
        CustomerDocument::TYPE_PERSONAL_PHOTO,
        CustomerDocument::TYPE_NATIONAL_ID,
        CustomerDocument::TYPE_OTHER,
    ];

    /** أنواع تبقى فيها مستند واحد فقط (يُستبدل بدل ما يتعمل زي) */
    private const SINGLE_INSTANCE_TYPES = [
        CustomerDocument::TYPE_PASSPORT_PHOTO,
        CustomerDocument::TYPE_PERSONAL_PHOTO,
        CustomerDocument::TYPE_NATIONAL_ID,
    ];

    public function list(Customer $customer, ?string $type = null, int $perPage = 20): LengthAwarePaginator
    {
        return $customer->documents()
            ->when($type, fn ($q) => $q->where('type', $type))
            ->latest()
            ->paginate($perPage)
            ->through(fn (CustomerDocument $d) => $this->format($d));
    }

    public function show(Customer $customer, int $id): CustomerDocument
    {
        $doc = $customer->documents()->find($id);

        if (! $doc) {
            throw new ModelNotFoundException(__('messages.document_not_found'));
        }

        return $doc;
    }

    /**
     * رفع مستند جديد. لو النوع من SINGLE_INSTANCE_TYPES، يُستبدل القديم.
     *
     * @param  Customer  $customer
     * @param  UploadedFile  $file
     * @param  array{type:string,title:?string,notes:?string,expires_at:?string}  $data
     */
    public function store(Customer $customer, UploadedFile $file, array $data): CustomerDocument
    {
        $type = $data['type'] ?? CustomerDocument::TYPE_OTHER;

        if (! in_array($type, self::ALLOWED_TYPES, true)) {
            throw ValidationException::withMessages([
                'type' => ['نوع المستند غير مدعوم.'],
            ]);
        }

        // التحقق من نوع الملف (صور أو PDF)
        $allowedMimes = ['image/jpeg', 'image/png', 'image/webp', 'image/jpg', 'application/pdf'];
        if (! in_array($file->getMimeType(), $allowedMimes, true)) {
            throw ValidationException::withMessages([
                'file' => ['صيغة الملف غير مدعومة (مسموح: JPG / PNG / WebP / PDF).'],
            ]);
        }

        // التحقق من الحجم (أقصى 5MB)
        if ($file->getSize() > 5 * 1024 * 1024) {
            throw ValidationException::withMessages([
                'file' => ['حجم الملف أكبر من 5 ميجابايت.'],
            ]);
        }

        $ext  = $file->getClientOriginalExtension() ?: 'bin';
        $path = "customer-documents/{$customer->id}/{$type}-" . Str::random(8) . ".{$ext}";
        Storage::disk(self::DISK)->putFileAs('', $file, $path);

        // لو نوع المستند من النوع اللي بيمثّل صورة شخصية أو جواز أو بطاقة → استبدل القديم
        if (in_array($type, self::SINGLE_INSTANCE_TYPES, true)) {
            $existing = $customer->documents()->where('type', $type)->get();
            foreach ($existing as $old) {
                if (Storage::disk(self::DISK)->exists($old->file_path)) {
                    Storage::disk(self::DISK)->delete($old->file_path);
                }
                $old->delete();
            }
        }

        return CustomerDocument::create([
            'customer_id' => $customer->id,
            'type'        => $type,
            'title'       => $data['title'] ?? null,
            'file_path'   => $path,
            'mime'        => $file->getMimeType(),
            'size_bytes'  => $file->getSize(),
            'notes'       => $data['notes'] ?? null,
            'expires_at'  => $data['expires_at'] ?? null,
        ])->fresh();
    }

    public function destroy(Customer $customer, int $id): void
    {
        $doc = $this->show($customer, $id);

        if (Storage::disk(self::DISK)->exists($doc->file_path)) {
            Storage::disk(self::DISK)->delete($doc->file_path);
        }

        $doc->delete();
    }

    /**
     * توليد URL موقّت للتنزيل (expires بعد ساعة افتراضيًا).
     */
    public function temporaryUrl(CustomerDocument $doc, int $expiresMinutes = 60): string
    {
        if (! Storage::disk(self::DISK)->exists($doc->file_path)) {
            throw new ModelNotFoundException('الملف غير موجود.');
        }

        return Storage::disk(self::DISK)->temporaryUrl(
            $doc->file_path,
            now()->addMinutes($expiresMinutes),
            ['ResponseContentDisposition' => 'attachment; filename="' . basename($doc->file_path) . '"']
        );
    }

    public function format(CustomerDocument $d): array
    {
        return [
            'id'         => $d->id,
            'type'       => $d->type,
            'type_label' => $d->typeLabel(),
            'title'      => $d->title,
            'mime'       => $d->mime,
            'size_bytes' => (int) $d->size_bytes,
            'notes'      => $d->notes,
            'expires_at' => $d->expires_at?->toIso8601String(),
            'is_expired' => $d->isExpired(),
            'created_at' => $d->created_at?->toIso8601String(),
        ];
    }
}
