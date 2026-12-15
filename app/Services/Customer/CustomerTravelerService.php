<?php

namespace App\Services\Customer;

use App\Models\Customer;
use App\Models\CustomerTraveler;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * إدارة المسافرين المرتبطين بحساب العميل.
 * - CRUD كامل.
 * - منع تكرار نفس العميل بمستند مكرر.
 * - فحص انتهاء جواز السفر.
 */
class CustomerTravelerService
{
    public function list(Customer $customer, array $filters = []): LengthAwarePaginator
    {
        return $customer->travelers()
            ->when($filters['q'] ?? null, function ($q, $s) {
                $q->where(function ($sub) use ($s) {
                    $sub->where('full_name', 'like', "%{$s}%")
                        ->orWhere('name_ar', 'like', "%{$s}%")
                        ->orWhere('name_en', 'like', "%{$s}%")
                        ->orWhere('id_number', 'like', "%{$s}%")
                        ->orWhere('passport_number', 'like', "%{$s}%");
                });
            })
            ->when($filters['relationship'] ?? null, fn ($q, $r) => $q->where('relationship', $r))
            ->when($filters['id_type'] ?? null, fn ($q, $t) => $q->where('id_type', $t))
            ->latest()
            ->paginate($filters['per_page'] ?? 20)
            ->through(fn (CustomerTraveler $t) => $this->format($t));
    }

    public function show(Customer $customer, int $id): CustomerTraveler
    {
        $traveler = $customer->travelers()->find($id);

        if (! $traveler) {
            throw new ModelNotFoundException(__('messages.traveler_not_found'));
        }

        return $traveler;
    }

    public function create(Customer $customer, array $data): CustomerTraveler
    {
        $this->guardUnique($customer, $data['id_type'], $data['id_number'], null);

        if (! empty($data['is_primary'])) {
            // إزالة is_primary من باقي المسافرين
            $customer->travelers()->update(['is_primary' => false]);
        }

        $data = $this->prepareBilingual($data, true);

        /** @var CustomerTraveler $traveler */
        $traveler = $customer->travelers()->create($data);

        return $traveler->fresh();
    }

    public function update(Customer $customer, int $id, array $data): CustomerTraveler
    {
        $traveler = $this->show($customer, $id);

        $this->guardUnique(
            $customer,
            $data['id_type'] ?? $traveler->id_type->value,
            $data['id_number'] ?? $traveler->id_number,
            $traveler->id
        );

        if (! empty($data['is_primary'])) {
            $customer->travelers()
                ->whereKeyNot($traveler->id)
                ->update(['is_primary' => false]);
        }

        $traveler->fill($this->prepareBilingual($data, false))->save();

        return $traveler->fresh();
    }

    public function delete(Customer $customer, int $id): bool
    {
        $traveler = $this->show($customer, $id);

        if ($traveler->photo_path && Storage::disk('public')->exists($traveler->photo_path)) {
            Storage::disk('public')->delete($traveler->photo_path);
        }

        return $traveler->delete();
    }

    /** رفع صورة مسافر */
    public function uploadPhoto(Customer $customer, int $id, string $fileContent, string $extension = 'jpg'): CustomerTraveler
    {
        $traveler = $this->show($customer, $id);

        $path = "customers/{$customer->id}/travelers/{$traveler->id}-" . Str::random(6) . ".{$extension}";
        Storage::disk('public')->put($path, $fileContent);

        if ($traveler->photo_path && Storage::disk('public')->exists($traveler->photo_path)) {
            Storage::disk('public')->delete($traveler->photo_path);
        }

        $traveler->forceFill(['photo_path' => $path])->save();

        return $traveler->fresh();
    }

    /** قائمة المسافرين الذين تنتهي صلاحية جوازاتهم قريبًا (≤ 6 شهور) */
    public function expiringPassports(Customer $customer, int $months = 6): array
    {
        return $customer->travelers()
            ->whereNotNull('passport_expiry_date')
            ->where('passport_expiry_date', '<=', now()->addMonths($months))
            ->get()
            ->map(fn (CustomerTraveler $t) => $this->format($t))
            ->values()
            ->all();
    }

    // ===== Helpers =====

    /**
     * مزامنة الحقل القديم full_name مع الاسم المترجم عند الإنشاء فقط.
     * عند الإنشاء: full_name وحده يصبح الاسم العربي (العمود القديم كان عربيًا).
     * عند التحديث: لا نلمس full_name ولا نكتب فوق name_ar أو name_en.
     */
    private function prepareBilingual(array $data, bool $isCreate): array
    {
        if (! $isCreate) {
            return $data;
        }

        if (empty($data['full_name'])) {
            $data['full_name'] = $data['name_ar'] ?? $data['name_en'] ?? null;
        } elseif (empty($data['name_ar']) && empty($data['name_en'])) {
            $data['name_ar'] = $data['full_name'];
        }

        return $data;
    }

    private function guardUnique(Customer $customer, string $idType, string $idNumber, ?int $excludeId): void
    {
        $exists = $customer->travelers()
            ->where('id_type', $idType)
            ->where('id_number', $idNumber)
            ->when($excludeId, fn ($q) => $q->whereKeyNot($excludeId))
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'id_number' => [__('messages.traveler_duplicate')],
            ]);
        }
    }

    public function format(CustomerTraveler $t): array
    {
        return [
            'id'                       => $t->id,
            'full_name'                => $t->full_name,
            'name_ar'                  => $t->name_ar,
            'name_en'                  => $t->name_en,
            'name_i18n'                => $t->bilingualRaw('name'),
            'display_name'             => $t->displayName(),
            'id_type'                  => $t->id_type->value,
            'id_type_label'            => $t->id_type->label(),
            'id_number'                => $t->id_number,
            'nationality'              => $t->nationality,
            'gender'                   => $t->gender?->value,
            'gender_label'             => $t->gender?->label(),
            'birth_date'               => $t->birth_date?->toIso8601String(),
            'relationship'             => $t->relationship?->value,
            'relationship_label'       => $t->relationship?->label(),
            'passport_number'          => $t->passport_number,
            'passport_issuer'          => $t->passport_issuer,
            'passport_issue_date'      => $t->passport_issue_date?->toIso8601String(),
            'passport_expiry_date'     => $t->passport_expiry_date?->toIso8601String(),
            'passport_expiring_soon'   => $t->passportExpiringSoon(),
            'passport_expired'         => $t->passportExpired(),
            'phone'                    => $t->phone,
            'email'                    => $t->email,
            'photo_path'               => $t->photo_path,
            'photo_url'                => $t->photo_path ? \App\Support\MediaUrl::public($t->photo_path) : null,
            'notes'                    => $t->notes,
            'is_primary'               => (bool) $t->is_primary,
            'created_at'               => $t->created_at?->toIso8601String(),
        ];
    }
}
