<?php

namespace App\Services\Customer;

use App\Enums\EsimOrderStatus;
use App\Models\Customer;
use App\Models\EsimOrder;
use App\Models\EsimPackage;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * خدمة شرائح eSIM للعميل:
 *   - تصفح الباقات المنشورة (بحث/فلترة بالدولة)
 *   - تفاصيل باقة
 *   - شراء باقة (إنشاء order)
 *   - قائمة طلباتي
 *   - تفاصيل طلب
 *   - إلغاء طلب (لو Pending فقط)
 *
 * علاقة الطلب بالعميل: عبر `client_email`.
 */
class CustomerEsimService
{
    // ===== 1) تصفّح الباقات =====

    public function list(array $filters): LengthAwarePaginator
    {
        return EsimPackage::query()
            ->where('is_published', true)
            ->when($filters['q'] ?? null, function ($q, $s) {
                $q->where(function ($sub) use ($s) {
                    $sub->where('country', 'like', "%{$s}%")
                        ->orWhere('coverage', 'like', "%{$s}%");
                });
            })
            ->when($filters['country'] ?? null, fn ($q, $c) => $q->where('country', $c))
            ->when(($filters['sort'] ?? 'latest') === 'price_asc', fn ($q) => $q->orderBy('sell_price'))
            ->when(($filters['sort'] ?? null) === 'price_desc', fn ($q) => $q->orderByDesc('sell_price'))
            ->when(($filters['sort'] ?? 'latest') === 'latest', fn ($q) => $q->latest())
            ->paginate($filters['per_page'] ?? 12)
            ->through(fn (EsimPackage $p) => $this->formatPackageListItem($p));
    }

    /** تفاصيل باقة */
    public function show(int $id): array
    {
        $package = EsimPackage::query()
            ->where('is_published', true)
            ->find($id);

        if (! $package) {
            throw new ModelNotFoundException(__('messages.esim_package_not_found'));
        }

        return $this->formatPackageDetail($package);
    }

    /** قائمة الدول المتاحة (للفلتر) */
    public function countries(): array
    {
        return EsimPackage::query()
            ->where('is_published', true)
            ->select('country')
            ->selectRaw('COUNT(*) as packages_count, MIN(sell_price) as price_from')
            ->groupBy('country')
            ->orderBy('country')
            ->get()
            ->map(fn ($r) => [
                'name'           => $r->country,
                'packages_count' => (int) $r->packages_count,
                'price_from'     => (float) $r->price_from,
            ])
            ->all();
    }

    // ===== 2) الشراء =====

    /**
     * شراء باقة eSIM (إنشاء order).
     * - يتحقق من وجود الباقة ومنشورة.
     * - يحسب amount = sell_price.
     * - يحسب commission_amount = sell_price - final_cost (هامش الربح).
     * - يربط الطلب بالعميل عبر client_email + client_name.
     * - الحالة الأولية: Pending.
     */
  public function createOrder(Customer $customer, array $data): EsimOrder
{
    return DB::transaction(function () use ($customer, $data) {
        $package = EsimPackage::query()
            ->where('is_published', true)
            ->find($data['esim_package_id'] ?? null);

        if (! $package) {
            throw ValidationException::withMessages([
                'esim_package_id' => [__('messages.esim_package_not_found')],
            ]);
        }

        $amount = (float) $package->sell_price;
        $commission = $package->profit();

        $travelerName = $customer->name;
        if (! empty($data['traveler_id'])) {
            $traveler = $customer->travelers()->find($data['traveler_id']);
            if ($traveler) {
                $travelerName = $traveler->full_name;
            }
        }

        do {
            $reference = 'ES-' . random_int(10000, 99999);
        } while (EsimOrder::where('reference', $reference)->exists());

        return EsimOrder::create([
            'reference'          => $reference,
            'esim_package_id'    => $package->id,
            'customer_id'        => $customer->id,
            'client_name'        => $travelerName,
            'client_email'       => $customer->email,
            'amount'             => $amount,
            'commission_amount'  => $commission,
            'status'             => EsimOrderStatus::Pending->value,
        ])->fresh(['package']);
    });
}
    /** قائمة طلبات العميل */
    public function myOrders(Customer $customer, array $filters): LengthAwarePaginator
    {
        return $customer->esimOrders()
            ->with(['package:id,country,data_amount,validity_days,unlimited,sell_price'])
            ->when($filters['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->latest()
            ->paginate($filters['per_page'] ?? 15)
            ->through(fn (EsimOrder $o) => $this->formatOrder($o));
    }

    /** تفاصيل طلب */
    public function showOrder(Customer $customer, int $id): EsimOrder
    {
        $order = $customer->esimOrders()
            ->with(['package'])
            ->find($id);

        if (! $order) {
            throw new ModelNotFoundException(__('messages.esim_order_not_found'));
        }

        return $order;
    }

    /** إلغاء طلب (لو Pending فقط) */
    public function cancelOrder(Customer $customer, int $id): EsimOrder
    {
        $order = $this->showOrder($customer, $id);

        if ($order->status !== EsimOrderStatus::Pending) {
            throw ValidationException::withMessages([
                'order' => [__('messages.esim_cancel_not_allowed')],
            ]);
        }

        $order->update([
            'status' => EsimOrderStatus::Refunded->value,
        ]);

        return $order->fresh(['package:id,country,data_amount']);
    }

    // ===== Helpers =====

    public function formatPackageListItem(EsimPackage $p): array
    {
        return [
            'id'             => $p->id,
            'country'        => $p->country,
            'data_amount'    => $p->data_amount,
            'validity_days'  => $p->validity_days ? (int) $p->validity_days : null,
            'validity_label' => $p->validityLabel(),
            'unlimited'      => (bool) $p->unlimited,
            'sell_price'     => (float) $p->sell_price,
            'coverage'       => $p->coverage,
            'speed'          => $p->speed,
        ];
    }

    public function formatPackageDetail(EsimPackage $p): array
    {
        return array_merge($this->formatPackageListItem($p), [
            'features'      => $p->features,
            'activation'    => $p->activation,
            'refund_policy' => $p->refund_policy,
            'provider_cost'=> (float) $p->provider_cost,
            'final_cost'   => (float) $p->final_cost,
        ]);
    }

    public function formatOrder(EsimOrder $o): array
    {
        return [
            'id'            => $o->id,
            'reference'     => $o->reference,
            'package'       => $o->package ? [
                'id'            => $o->package->id,
                'country'       => $o->package->country,
                'data_amount'   => $o->package->data_amount,
                'validity_days' => $o->package->validity_days ? (int) $o->package->validity_days : null,
                'unlimited'     => (bool) $o->package->unlimited,
            ] : null,
            'client_name'   => $o->client_name,
            'amount'        => (float) $o->amount,
            'status'        => $o->status->value,
            'status_label'  => $o->status->label(),
            'service_label' => $o->serviceLabel(),
            'created_at'    => $o->created_at?->toIso8601String(),
        ];
    }
}
