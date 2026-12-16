<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Trait للـ Resources بيساعد على إرجاع الحقول الثنائية اللغة بطريقة موحّدة.
 *
 * القاعدة:
 *   - لو الـ request من جهة الأدمن → نرجّع الحقل كـ array {ar, en}
 *   - لو مش أدمن → نرجّع الحقل باللغة الحالية (string)
 *
 * الاستخدام في أي Resource:
 *   use LocalizesResource;
 *
 *   public function toArray($request): array {
 *       return [
 *           'id' => $this->id,
 *           'name' => $this->localized('name'),
 *           'name_i18n' => $this->whenAdmin($this->bilingualRaw('name')),
 *           ...
 *       ];
 *   }
 *
 * لازم الـ model يكون بيستخدم HasTranslatableColumns trait.
 */
trait LocalizesResource
{
    /**
     * يرجّع الحقل باللغة الحالية للعادي، أو كـ array كامل للأدمن.
     */
    protected function localized(string $field, ?string $locale = null): mixed
    {
        if (! method_exists($this->resource, 'localized')) {
            // fallback: لو الـ model مش بيستخدم الـ trait
            return $this->resource->{$field};
        }

        if ($this->isAdminRequest()) {
            return $this->resource->bilingualRaw($field);
        }

        return $this->resource->localized($field, $locale);
    }

    /**
     * يرجّع الحقل الثنائي كامل دايماً (للأدمن أو لأي حد محتاجه).
     */
    protected function bilingualRaw(string $field): ?array
    {
        if (! method_exists($this->resource, 'bilingualRaw')) {
            return null;
        }

        return $this->resource->bilingualRaw($field);
    }

    /**
     * يرجّع القيمة بس لو الـ request من الأدمن.
     * مثال: 'name_i18n' => $this->whenAdmin($this->bilingualRaw('name'))
     */
    protected function whenAdmin(mixed $value): mixed
    {
        if (! $this->isAdminRequest()) {
            return new \Illuminate\Http\Resources\MissingValue();
        }

        return $value;
    }
    /**
     * للأدمن والتشغيل بس: ينفّذ الدالة بالعربي والإنجليزي ويرجّع {ar, en}،
     * وبعدها يرجّع لغة الطلب الأصلية. لغير الأدمن بيرجّع MissingValue.
     */
    protected function bothLocalesWhenAdmin(callable $resolver): mixed
    {
        if (! $this->isAdminRequest()) {
            return new \Illuminate\Http\Resources\MissingValue();
        }

        $original = app()->getLocale();

        try {
            app()->setLocale('ar');
            $ar = $resolver();

            app()->setLocale('en');
            $en = $resolver();
        } finally {
            app()->setLocale($original);
        }

        return ['ar' => $ar, 'en' => $en];
    }
    /**
     * هل الـ request من جهة الأدمن؟
     * الـ flag بيتحدد في SetLocale middleware.
     */
    protected function isAdminRequest(): bool
    {
        $request = request();

        return (bool) $request?->attributes->get('is_admin_request', false);
    }
}