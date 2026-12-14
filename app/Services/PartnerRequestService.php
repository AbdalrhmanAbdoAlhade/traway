<?php

namespace App\Services;

use App\Enums\PartnerType;
use App\Enums\RequestStatus;
use App\Enums\UserStatus;
use App\Models\Partner;
use App\Models\PartnerRequest;
use App\Models\User;
use App\Notifications\PartnerRequestRejectedNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\UploadedFile;

class PartnerRequestService
{
    private const DOCUMENT_TYPES = [
        'tourism_license',
        'hotel_license',
        'commercial_register',
        'tax_card',
    ];

    public function __construct(private readonly AccountActivationService $activationService)
    {
    }

    public function submit(
    array $data,
    array $files,
    ?UploadedFile $coverImage = null
): PartnerRequest {
    return DB::transaction(function () use ($data, $files, $coverImage) {
        $request = PartnerRequest::create([
            'type' => $data['type'],
            ...$this->bilingualAttributes($data),
            'contact_name' => $data['contact_name'],
            'phone' => $data['phone'],
            'email' => $data['email'],
            'status' => RequestStatus::Pending,
            'accepted_terms_at' => now(),
        ]);

        $request->update([
            'request_number' => 'P-' . (1000 + $request->id),
        ]);

        if ($coverImage) {
            $request->update([
                'cover_image_path' => $coverImage->store(
                    "partners/requests/{$request->id}/cover",
                    'public'
                ),
            ]);
        }

        foreach (self::DOCUMENT_TYPES as $type) {
            if (! isset($files[$type])) {
                continue;
            }

            $file = $files[$type];

            $request->documents()->create([
                'type' => $type,
                'file_path' => $file->store(
                    "partner-requests/{$request->id}",
                    'local'
                ),
                'original_name' => $file->getClientOriginalName(),
            ]);
        }

        return $request->load('documents');
    });
}

    public function approve(PartnerRequest $request, User $admin): PartnerRequest
    {
        $this->ensurePending($request);

        $owner = DB::transaction(function () use ($request, $admin) {
            $legacyName = $this->cleanValue($request->business_name);
            $legacyCity = $this->cleanValue($request->city);

            // حقول اللغة الصريحة لها الأولوية، والتخمين من الحروف للحقول القديمة فقط.
            $nameAr = $this->cleanValue($request->business_name_ar);
            $nameEn = $this->cleanValue($request->business_name_en);
            if ($nameAr === null && $nameEn === null) {
                [$nameAr, $nameEn] = $this->detectLanguages($legacyName);
            }

            $cityAr = $this->cleanValue($request->city_ar);
            $cityEn = $this->cleanValue($request->city_en);
            if ($cityAr === null && $cityEn === null) {
                [$cityAr, $cityEn] = $this->detectLanguages($legacyCity);
            }

            $partner = Partner::create(Partner::normalizeBilingualData([
                'type' => $request->type,
                // العمود القديم يبقى مملوءًا للتوافق.
                'name' => $legacyName ?? $nameAr ?? $nameEn,
                'name_ar' => $nameAr,
                'name_en' => $nameEn,
                'city' => $legacyCity ?? $cityAr ?? $cityEn,
                'city_ar' => $cityAr,
                'city_en' => $cityEn,
                'cover_image_path' => $request->cover_image_path,
                'status' => 'active',
            ]));

            $owner = User::create([
                'name' => $request->contact_name,
                'email' => $request->email,
                'phone' => $request->phone,
                'role' => $request->type->ownerRole(),
                'partner_id' => $partner->id,
                'status' => UserStatus::Pending,
            ]);

            $request->update([
                'status' => RequestStatus::Approved,
                'partner_id' => $partner->id,
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
            ]);

            return $owner;
        });

        $this->activationService->sendInvitation($owner);

        return $request->fresh(['documents', 'partner']);
    }

    public function reject(PartnerRequest $request, User $admin, string $reason): PartnerRequest
    {
        $this->ensurePending($request);

        $request->update([
            'status' => RequestStatus::Rejected,
            'rejection_reason' => $reason,
            'reviewed_by' => $admin->id,
            'reviewed_at' => now(),
        ]);

        Notification::route('mail', $request->email)
            ->notify(new PartnerRequestRejectedNotification($request));

        return $request->fresh(['documents']);
    }

    /**
     * تجهيز أعمدة الاسم والمدينة من الحقول الصريحة أو القديمة.
     * الحقول القديمة تبقى مملوءة، والأعمدة ar/en تُكتب لو موجودة في الجدول.
     */
    private function bilingualAttributes(array $data): array
    {
        $legacyName = $this->cleanValue($data['business_name'] ?? null);
        $legacyCity = $this->cleanValue($data['city'] ?? null);

        $nameAr = $this->cleanValue($data['business_name_ar'] ?? null) ?? $legacyName;
        $nameEn = $this->cleanValue($data['business_name_en'] ?? null);

        $cityAr = $this->cleanValue($data['city_ar'] ?? null) ?? $legacyCity;
        $cityEn = $this->cleanValue($data['city_en'] ?? null);

        $attributes = [
            'business_name' => $legacyName ?? $nameAr ?? $nameEn,
            'city' => $legacyCity ?? $cityAr ?? $cityEn,
        ];

        foreach ([
            'business_name_ar' => $nameAr,
            'business_name_en' => $nameEn,
            'city_ar' => $cityAr,
            'city_en' => $cityEn,
        ] as $column => $value) {
            if (Schema::hasColumn('partner_requests', $column)) {
                $attributes[$column] = $value;
            }
        }

        return $attributes;
    }

    private function cleanValue(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }

    /** @return array{0: ?string, 1: ?string} */
    private function detectLanguages(?string $value): array
    {
        if ($value === null) {
            return [null, null];
        }

        $isArabic = preg_match('/\p{Arabic}/u', $value) === 1;

        return $isArabic ? [$value, null] : [null, $value];
    }

    private function ensurePending(PartnerRequest $request): void
    {
        if (! $request->isPending()) {
            throw ValidationException::withMessages([
                'request' => ['تمت مراجعة هذا الطلب من قبل.'],
            ]);
        }
    }
}
