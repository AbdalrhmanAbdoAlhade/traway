<?php

namespace App\Services\Admin;

use App\Enums\PartnerType;
use App\Enums\RequestStatus;
use App\Models\Booking;
use App\Models\Partner;
use App\Models\PartnerRequest;
use App\Models\Trip;
use App\Models\User;
use App\Models\VisaRequest;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use App\Models\CompanyProfile;
use App\Support\MediaUrl;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AdminPartnerService
{
    public function list(string $tab, array $filters): array
    {
        if ($tab === 'requests') {
            $requests = PartnerRequest::query()
                ->where('status', RequestStatus::Pending)
                ->with('documents')
                ->latest()
                ->paginate($filters['per_page'] ?? 15);

            return ['tab' => 'requests', 'items' => $requests];
        }

        $type = $tab === 'hotels' ? PartnerType::Hotel : PartnerType::TourismCompany;

        $partners = Partner::query()
            ->where('type', $type)
            ->when($filters['q'] ?? null, fn ($q, $s) => $q->where(function ($sub) use ($s) {
                $sub->where('name_ar', 'like', "%{$s}%")
                    ->orWhere('name_en', 'like', "%{$s}%")
                    ->orWhere('city_ar', 'like', "%{$s}%")
                    ->orWhere('city_en', 'like', "%{$s}%");
            }))
            ->with(['documents', 'users:id,partner_id'])
            ->paginate($filters['per_page'] ?? 15);

        $items = $partners->through(fn (Partner $p) => [
            'id' => $p->id,
            'name' => $p->name,
            'name_i18n' => $p->bilingualRaw('name'),
            'city' => $p->city,
            'city_i18n' => $p->bilingualRaw('city'),
            'type' => $p->type->value,
            'active_trips' => Trip::query()->where('partner_id', $p->id)->where('status', 'published')->count(),
            'visas_per_month' => VisaRequest::query()->where('partner_id', $p->id)->where('created_at', '>=', now()->startOfMonth())->count(),
            'team_size' => $p->users->count(),
            'commission' => (float) $p->commission_rate,
            'status' => $this->displayStatus($p),
            'action' => $this->action($p),
        ]);

        return ['tab' => $tab, 'items' => $items];
    }

    public function counts(): array
    {
        return [
            'companies' => Partner::query()->where('type', PartnerType::TourismCompany)->count(),
            'hotels' => Partner::query()->where('type', PartnerType::Hotel)->count(),
            'requests' => PartnerRequest::query()->where('status', RequestStatus::Pending)->count(),
        ];
    }

    /** بانتظار الموافقة / مستند منتهي / موقوف / نشط */
    private function displayStatus(Partner $p): string
    {
        $ar = app()->getLocale() === 'ar';

        if (PartnerRequest::query()->where('partner_id', $p->id)->where('status', RequestStatus::Pending)->exists()) {
            return $ar ? 'بانتظار الموافقة' : 'Pending approval';
        }

        if ($p->hasExpiredDocuments()) {
            return $ar ? 'مستند منتهي' : 'Expired document';
        }

        if ($p->isSuspended()) {
            return $ar ? 'موقوف' : 'Suspended';
        }

        return $ar ? 'نشط' : 'Active';
    }

    private function action(Partner $p): string
    {
        if ($p->hasExpiredDocuments() || $p->isSuspended()) {
            return app()->getLocale() === 'ar' ? 'مراجعة' : 'Review';
        }

        return app()->getLocale() === 'ar' ? 'إدارة' : 'Manage';
    }

    public function updateCommission(Partner $p, float $rate): Partner
    {
        $p->update(['commission_rate' => $rate]);

        return $p->fresh();
    }

    public function suspend(Partner $p): Partner
    {
        $p->update(['status' => 'suspended']);

        return $p->fresh();
    }

    public function activate(Partner $p): Partner
    {
        $p->update(['status' => 'active']);

        return $p->fresh();
    }
    private const DOCUMENT_LABELS = [
        'tourism_license'     => 'رخصة السياحة',
        'commercial_register' => 'السجل التجاري',
        'tax_card'            => 'البطاقة الضريبية',
        'hotel_license'       => 'رخصة الفندق',
    ];

    public static function documentLabel(?string $type): ?string
    {
        if (! $type) {
            return null;
        }

        $ar = app()->getLocale() === 'ar';
        $english = [
            'tourism_license'     => 'Tourism license',
            'commercial_register' => 'Commercial register',
            'tax_card'            => 'Tax card',
            'hotel_license'       => 'Hotel license',
        ];

        return ($ar ? self::DOCUMENT_LABELS[$type] : ($english[$type] ?? null)) ?? $type;
    }

    /** تفاصيل شريك كاملة للأدمن */
    public function details(Partner $partner): array
    {
        $partner->load(['documents', 'hotelProfile']);

        $staff = $partner->users()
            ->get(['id', 'name', 'email', 'phone', 'role', 'status', 'created_at'])
            ->map(fn ($u) => [
                'id'         => $u->id,
                'name'       => $u->name,
                'email'      => $u->email,
                'phone'      => $u->phone,
                'role'       => $u->role,
                'status'     => $u->status,
                'created_at' => $u->created_at?->toIso8601String(),
            ])->values()->all();

        // ملفات الشريك المعتمدة
        $documents = $partner->documents->map(fn ($d) => [
            'id'          => $d->id,
            'source'      => 'partner',
            'type'        => $d->type,
            'type_label'  => self::documentLabel($d->type),
            'file_url'    => MediaUrl::public($d->file_path),
            'expiry_date' => $d->expiry_date?->format('Y-m-d'),
            'is_expired'  => $d->isExpired(),
        ])->values()->all();

        // ملفات الطلب الأصلي (التسجيل) إن وُجد
        $request = PartnerRequest::query()
            ->where('partner_id', $partner->id)
            ->with('documents')
            ->latest()
            ->first();

        $requestDocuments = $request
            ? $request->documents->map(fn ($d) => [
                'id'            => $d->id,
                'source'        => 'request',
                'type'          => $d->type,
                'type_label'    => self::documentLabel($d->type),
                'original_name' => $d->original_name,
                'file_url'      => MediaUrl::public($d->file_path),
            ])->values()->all()
            : [];

        // بروفايل الشركة (إن وُجد ربط بالشريك) وملفاته
        $company = null;
        $companyDocuments = [];
        if (Schema::hasColumn('company_profiles', 'partner_id')) {
            $profile = CompanyProfile::query()->where('partner_id', $partner->id)->first();

            if ($profile) {
                $company = $profile->toArray();
                $companyDocuments = DB::table('company_documents')
                    ->where('company_profile_id', $profile->id)
                    ->get()
                    ->map(fn ($d) => [
                        'id'            => $d->id,
                        'source'        => 'company',
                        'type'          => $d->type,
                        'type_label'    => self::documentLabel($d->type),
                        'original_name' => $d->original_name,
                        'file_url'      => MediaUrl::public($d->file_path),
                    ])->all();
            }
        }

        $visas = VisaRequest::query()
            ->where('partner_id', $partner->id)
            ->with('type:id,name,name_ar,name_en')
            ->latest()
            ->limit(20)
            ->get()
            ->map(fn (VisaRequest $v) => [
                'id'           => $v->id,
                'reference'    => $v->reference,
                'customer_id'  => $v->customer_id,
                'client_name'  => $v->client_name,
                'country_code' => $v->country_code,
                'type_name'    => $v->type?->name,
                'amount'       => (float) $v->amount,
                'status'       => $v->status->value,
                'status_label' => $v->status->label(),
                'created_at'   => $v->created_at?->toIso8601String(),
            ])->values()->all();

        return [
            'id'              => $partner->id,
            'type'            => $partner->type->value,
            'name'            => $partner->name,
            'city'            => $partner->city,
            'cover_image'     => MediaUrl::public($partner->cover_image_path),
            'status'          => $partner->status,
            'status_label'    => $this->displayStatus($partner),
            'commission_rate' => (float) $partner->commission_rate,
            'created_at'      => $partner->created_at?->toIso8601String(),
            'request_id'      => $request?->id,
            'stats'           => [
                'team_size'       => count($staff),
                'active_trips'    => Trip::query()->where('partner_id', $partner->id)->where('status', 'published')->count(),
                'trip_bookings'   => Booking::query()->where('partner_id', $partner->id)->count(),
                'hotel_bookings'  => $partner->hotelBookings()->count(),
                'visa_requests'   => VisaRequest::query()->where('partner_id', $partner->id)->count(),
                'visas_this_month'=> VisaRequest::query()->where('partner_id', $partner->id)->where('created_at', '>=', now()->startOfMonth())->count(),
            ],
            'hotel_profile'   => $partner->hotelProfile?->toArray(),
            'company_profile' => $company,
            'documents'       => array_merge($documents, $requestDocuments, $companyDocuments),
            'staff'           => $staff,
            'visas'           => $visas,
        ];
    }
    /** إضافة شريك يدويًا من زر "إضافة شريك" */
    public function create(array $data): array
    {
        $partner = Partner::create(Partner::normalizeBilingualData([
            'type' => $data['type'],
            'name' => $data['name'] ?? $data['name_ar'] ?? null,
            'name_ar' => $data['name_ar'] ?? null,
            'name_en' => $data['name_en'] ?? null,
            'city' => $data['city'] ?? $data['city_ar'] ?? null,
            'city_ar' => $data['city_ar'] ?? null,
            'city_en' => $data['city_en'] ?? null,
            'status' => 'active',
            'commission_rate' => $data['commission_rate'] ?? 10.00,
        ]));

        $owner = User::create([
            'name' => $data['contact_name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'role' => $data['type'] === PartnerType::Hotel->value ? 'hotel_owner' : 'company_owner',
            'partner_id' => $partner->id,
            'status' => 'pending',
        ]);

        return [$partner, $owner];
    }
}
