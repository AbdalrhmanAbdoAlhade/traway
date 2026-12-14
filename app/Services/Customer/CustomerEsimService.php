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
use Illuminate\Support\Str;
use App\Models\PromoCode;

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
            ->when($filters['country_iso'] ?? null, fn ($q, $c) => $q->where('country_iso', strtoupper($c)))
            ->when(($filters['sort'] ?? 'latest') === 'price_asc', fn ($q) => $q->orderBy('sell_price'))
            ->when(($filters['sort'] ?? null) === 'price_desc', fn ($q) => $q->orderByDesc('sell_price'))
            ->when(($filters['sort'] ?? 'latest') === 'latest', fn ($q) => $q->latest())
            ->paginate($filters['per_page'] ?? 12)
            ->through(fn (EsimPackage $p) => $this->formatPackageListItem($p));
    }
    /**
     * يتحقق من كود الخصم ويرجع الكوبون + الحسابات.
     * $lock = true جوه transaction لمنع تجاوز max_uses عند الشراء المتزامن.
     *
     * @return array{promo: PromoCode, original: float, discount: float, final: float}
     */
    private function resolveCoupon(Customer $customer, EsimPackage $package, string $code, bool $lock = false): array
    {
        $query = PromoCode::query()->whereRaw('LOWER(code) = ?', [mb_strtolower(trim($code))]);

        if ($lock) {
            $query->lockForUpdate();
        }

        $promo = $query->first();

        if (! $promo || ! $promo->isValid()) {
            throw ValidationException::withMessages([
                'code' => [__('messages.coupon_invalid')],
            ]);
        }

        if ($promo->applies_to !== null && $promo->applies_to !== 'esim') {
            throw ValidationException::withMessages([
                'code' => [__('messages.coupon_not_applicable')],
            ]);
        }

        if ($promo->scope === 'first_booking') {
            $hasPrevious = $customer->bookings()->exists()
                || $customer->visaRequests()->exists()
                || $customer->esimOrders()->exists();

            if ($hasPrevious) {
                throw ValidationException::withMessages([
                    'code' => [__('messages.coupon_first_booking_only')],
                ]);
            }
        }

        // حد الاستخدام لكل عميل: مرة واحدة (الطلبات الملغاة/المستردة لا تُحسب)
        $alreadyUsed = EsimOrder::query()
            ->where('customer_id', $customer->id)
            ->where('promo_code', $promo->code)
            ->where('status', '!=', EsimOrderStatus::Refunded->value)
            ->exists();

        if ($alreadyUsed) {
            throw ValidationException::withMessages([
                'code' => [__('messages.coupon_already_used')],
            ]);
        }

        $original = (float) $package->sell_price;
        $discount = round($original * $promo->discount_percent / 100, 2);

        return [
            'promo'    => $promo,
            'original' => $original,
            'discount' => $discount,
            'final'    => round($original - $discount, 2),
        ];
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

       public function countries(): array
    {
        return EsimPackage::query()
            ->where('is_published', true)
            ->select('country', 'country_iso')
            ->selectRaw('COUNT(*) as packages_count, MIN(sell_price) as price_from')
            ->groupBy('country', 'country_iso')
            ->orderBy('country')
            ->get()
            ->map(fn ($r) => [
                'name'           => $r->country,
                'country_iso'    => $r->country_iso,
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

        // Find published eSIM package
        $package = EsimPackage::query()
            ->where('is_published', true)
            ->find($data['esim_package_id'] ?? null);

        if (! $package) {
            throw ValidationException::withMessages([
                'esim_package_id' => [__('messages.esim_package_not_found')],
            ]);
        }

        // Resolve traveler information
        $traveler = app(\App\Support\TravelerResolver::class)
            ->resolve(
                $customer,
                isset($data['traveler_id'])
                    ? (int) $data['traveler_id']
                    : null,
                ['name']
            );

        $travelerName = $traveler->full_name;

        // Calculate amount
        $amount = (float) $package->sell_price;
        $discount = 0.0;
        $promoCode = null;
        $promo = null;

        // Apply coupon if provided
        if (! empty($data['coupon_code'])) {
            $r = $this->resolveCoupon(
                $customer,
                $package,
                $data['coupon_code'],
                lock: true
            );

            $promo = $r['promo'];
            $promoCode = $promo->code;
            $discount = $r['discount'];
            $amount = $r['final'];
        }

        // Commission is deducted from profit margin
        // Profit cannot become negative
        $commission = max(
            0,
            round($package->profit() - $discount, 2)
        );

        // Generate unique order reference
        do {
            $reference = 'ES-' . random_int(10000, 99999);
        } while (
            EsimOrder::where('reference', $reference)->exists()
        );

        // Create eSIM order
        $order = EsimOrder::create([
            'reference' => $reference,
            'esim_package_id' => $package->id,
            'customer_id' => $customer->id,
            'client_name' => $travelerName,
            'client_email' => $customer->email,
            'amount' => $amount,
            'promo_code' => $promoCode,
            'discount_amount' => $discount,
            'commission_amount' => $commission,
            'status' => EsimOrderStatus::Pending->value,
        ]);

        // Increment coupon usage
        $promo?->incrementUsage();

        // Provision activation
        $this->provisionActivation($order);

        return $order->fresh(['package']);
    }, 3);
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
     /** إلغاء طلب (لو Pending فقط) + إرجاع استخدام الكوبون */
    public function cancelOrder(Customer $customer, int $id): EsimOrder
    {
        $order = $this->showOrder($customer, $id);

        if ($order->status !== EsimOrderStatus::Pending) {
            throw ValidationException::withMessages([
                'order' => [__('messages.esim_cancel_not_allowed')],
            ]);
        }

        return DB::transaction(function () use ($order) {
            $order->update([
                'status' => EsimOrderStatus::Refunded->value,
            ]);

            if ($order->promo_code) {
                PromoCode::query()
                    ->where('code', $order->promo_code)
                    ->where('used_count', '>', 0)
                    ->decrement('used_count');
            }

            return $order->fresh(['package:id,country,data_amount']);
        });
    }
  
    /**
     * بيانات التفعيل (SM-DP+ وكود التفعيل).
     * لحد ما يتربط مزود eSIM حقيقي: بنولّد بيانات تجريبية في غير الـ production فقط.
     * في الـ production لازم تيجي من المزود.
     */
    private function provisionActivation(EsimOrder $order): void
    {
        if (app()->environment('production')) {
            return;
        }

        $smdp = 'smdp.traway-test.example';
        $code = strtoupper(Str::random(16));

        $order->forceFill([
            'smdp_address'    => $smdp,
            'activation_code' => $code,
            'lpa_string'      => "LPA:1\${$smdp}\${$code}",
        ])->save();
    }
  
      /**
     * التحقق من كود خصم على باقة eSIM (من غير استهلاكه).
     * - الكود لازم يكون صالحًا (نشط، ضمن التواريخ، ولم يتجاوز الحد الأقصى).
     * - applies_to فاضي = ينطبق على كل الخدمات، وإلا لازم يكون 'esim'.
     * - scope = first_booking: صالح لو العميل مالوش أي حجز قبل كده.
     *
     * @return array{valid: bool, code: string, discount_percent: int, original_amount: float, discount_amount: float, final_amount: float}
     */
       public function validateCoupon(Customer $customer, int $packageId, string $code): array
    {
        $package = EsimPackage::query()
            ->where('is_published', true)
            ->find($packageId);

        if (! $package) {
            throw ValidationException::withMessages([
                'esim_package_id' => [__('messages.esim_package_not_found')],
            ]);
        }

        $r = $this->resolveCoupon($customer, $package, $code);

        return [
            'valid'            => true,
            'code'             => $r['promo']->code,
            'discount_percent' => (int) $r['promo']->discount_percent,
            'original_amount'  => $r['original'],
            'discount_amount'  => $r['discount'],
            'final_amount'     => $r['final'],
        ];
    }
  
    // ===== Helpers =====

       public function formatPackageListItem(EsimPackage $p): array
    {
        return [
            'id'             => $p->id,
            'country'        => $p->country,
            'country_iso'    => $p->country_iso,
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
        $hasActivation = $o->activation_code && $o->status !== EsimOrderStatus::Refunded;

        return [
            'id'            => $o->id,
            'reference'     => $o->reference,
            'package'       => $o->package ? [
                'id'            => $o->package->id,
                'country'       => $o->package->country,
                'country_iso'   => $o->package->country_iso,
                'data_amount'   => $o->package->data_amount,
                'validity_days' => $o->package->validity_days ? (int) $o->package->validity_days : null,
                'unlimited'     => (bool) $o->package->unlimited,
            ] : null,
            'client_name'   => $o->client_name,
            'amount'        => (float) $o->amount,
                      'promo_code'      => $o->promo_code,
            'discount_amount' => (float) $o->discount_amount,
            'status'        => $o->status->value,
            'status_label'  => $o->status->label(),
            'service_label' => $o->serviceLabel(),
            'activation'    => $hasActivation ? [
                'smdp_address'    => $o->smdp_address,
                'activation_code' => $o->activation_code,
                'qr_payload'      => $o->lpa_string,
            ] : null,
            'created_at'    => $o->created_at?->toIso8601String(),
        ];
    }
}
