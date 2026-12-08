<?php

namespace App\Services\Admin;

use App\Enums\EsimOrderStatus;
use App\Models\EsimOrder;
use App\Models\EsimPackage;
use App\Models\EsimSetting;
use App\Models\ReferenceCounter;
use App\Services\ReferenceService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EsimService
{
    public function __construct(private readonly ReferenceService $references)
    {
    }

    /** الشاشة كاملة: كارت المزود + الهامش + الباقات مجمعة بالدول + تبويبات الدول */
    public function overview(?string $country, ?string $countryIso = null): array
    {
        $settings = EsimSetting::current();

        $packages = EsimPackage::query()
            ->when($country, fn ($q, $c) => $q->where('country', $c))
            ->when($countryIso, fn ($q, $iso) => $q->where('country_iso', strtoupper($iso)))
            ->orderBy('final_cost')
            ->get()
            ->map(fn (EsimPackage $p) => [
                'id' => $p->id,
                'country' => $p->country,
                'country_iso' => $p->country_iso,
                'package' => $p->data_amount,
                'validity' => $p->validityLabel(),
                'provider_cost' => (float) $p->provider_cost,
                'final_cost' => (float) $p->final_cost,
                'sell_price' => (float) $p->sell_price,
                'profit' => $p->profit(),
                'is_published' => $p->is_published,
            ]);

        return [
            'provider' => [
                'name' => $settings->provider_name,
                'status' => $settings->status,
                'last_synced' => $settings->last_synced_at?->diffForHumans(),
                'countries_available' => $settings->countries_available,
                'balance' => (float) $settings->account_balance,
            ],
            'margin_percent' => (float) $settings->margin_percent,
            'sold_this_month' => EsimOrder::query()->where('created_at', '>=', now()->startOfMonth())->count(),
            'countries' => EsimPackage::query()->distinct()->orderBy('country')->pluck('country'),
            'packages' => $packages,
            'details' => $packages->first(),
        ];
    }

    public function updateMargin(float $percent): EsimSetting
    {
        $settings = EsimSetting::current();
        $settings->update(['margin_percent' => $percent]);

        return $settings;
    }

    /** مزامنة الباقات من API المزود (mock — ربطه لاحقًا بمزوّد حقيقي) */
    public function syncPackages(): array
    {
        $settings = EsimSetting::current();

        // TODO: استبدال هذا الاستدعاء بـ HTTP client على مزود eSIM الفعلي
        $fetched = []; // [['country' => ..., 'data_amount' => ..., 'provider_cost' => ...], ...]

        $settings->update([
            'status' => 'connected',
            'last_synced_at' => now(),
            'countries_available' => count($fetched) ?: $settings->countries_available,
        ]);

        return ['synced' => count($fetched)];
    }

    public function upsertPackage(array $data): EsimPackage
    {
        $final = round((float) $data['provider_cost'] * (1 + (float) EsimSetting::current()->margin_percent / 100), 2);

        return EsimPackage::query()->updateOrCreate(
            ['country' => $data['country'], 'data_amount' => $data['data_amount'], 'validity_days' => $data['validity_days'] ?? null],
            [
                ...$data,
                'final_cost' => $final,
                'sell_price' => $data['sell_price'] ?? $final,
            ]
        );
    }

public function updatePackage(EsimPackage $package, array $data): EsimPackage
{
    // إعادة حساب التكلفة النهائية فقط عند تغيير تكلفة المزود.
    if (array_key_exists('provider_cost', $data)) {
        $margin = (float) EsimSetting::current()->margin_percent;

        $data['final_cost'] = round(
            (float) $data['provider_cost'] * (1 + $margin / 100),
            2
        );
    }

    // الحقول غير المرسلة تظل كما هي، ومنها سعر البيع.
    $package->update($data);

    return $package->fresh();
}

public function deletePackage(EsimPackage $package): void
{
    DB::transaction(function () use ($package) {
        $lockedPackage = EsimPackage::query()
            ->whereKey($package->id)
            ->lockForUpdate()
            ->firstOrFail();

        if ($lockedPackage->orders()->exists()) {
            throw ValidationException::withMessages([
                'package' => [
                    'لا يمكن حذف الباقة لوجود طلبات شراء مرتبطة بها. يمكنك إلغاء نشرها بدلاً من حذفها.',
                ],
            ]);
        }

        $lockedPackage->delete();
    });
}

    public function togglePublish(EsimPackage $package): EsimPackage
    {
        $package->update(['is_published' => ! $package->is_published]);

        return $package->fresh();
    }

    public function sellOrder(array $data): EsimOrder
    {
        $package = EsimPackage::query()->whereKey($data['package_id'])->where('is_published', true)->firstOrFail();

        return EsimOrder::create([
            'reference' => $this->references->next('TW'),
            'esim_package_id' => $package->id,
            'client_name' => $data['client_name'],
            'amount' => (float) $package->sell_price,
            'commission_amount' => round((float) $package->sell_price - (float) $package->final_cost, 2),
            'status' => EsimOrderStatus::Active,
        ]);
    }
}
