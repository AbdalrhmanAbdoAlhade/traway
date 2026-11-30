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
            ->when($filters['q'] ?? null, fn ($q, $s) => $q->where('name', 'like', "%{$s}%"))
            ->with(['documents', 'users:id,partner_id'])
            ->paginate($filters['per_page'] ?? 15);

        $items = $partners->through(fn (Partner $p) => [
            'id' => $p->id,
            'name' => $p->name,
            'city' => $p->city,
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
        if (PartnerRequest::query()->where('partner_id', $p->id)->where('status', RequestStatus::Pending)->exists()) {
            return 'بانتظار الموافقة';
        }

        if ($p->hasExpiredDocuments()) {
            return 'مستند منتهي';
        }

        return $p->isSuspended() ? 'موقوف' : 'نشط';
    }

    private function action(Partner $p): string
    {
        if ($p->hasExpiredDocuments() || $p->isSuspended()) {
            return 'مراجعة';
        }

        return 'إدارة';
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

    /** إضافة شريك يدويًا من زر "إضافة شريك" */
    public function create(array $data): array
    {
        $partner = Partner::create([
            'type' => $data['type'],
            'name' => $data['name'],
            'city' => $data['city'] ?? null,
            'status' => 'active',
            'commission_rate' => $data['commission_rate'] ?? 10.00,
        ]);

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
