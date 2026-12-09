<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * يحدد لغة التطبيق (ar|en) لكل request.
 *
 * ترتيب الأولويات:
 *   1) ?lang=ar|en  (query param)  — للأمان والتجربة السريعة من Postman
 *   2) Accept-Language header       — المعيار للأباتشات من الموبايل/الويب
 *   3)APP_LOCALE env                — fallback أخير
 *
 * كمان بيحدد flag `is_admin_request` على الـ request
 * عشان الـ Resources تعرف ترجّع الحقول الثنائية كاملة للأدمن.
 */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        // 1) حدد اللغة
        $locale = $this->resolveLocale($request);
        app()->setLocale($locale);

        // 2) علّم الـ request لو من جهة الأدمن
        //    (كل routes الأدمن بتبدأ بـ admin/ حسب routes/api.php)
        $request->attributes->set(
            'is_admin_request',
            $request->is('api/v1/admin/*') || $this->isAdminUser($request),
        );

        return $next($request);
    }

    private function resolveLocale(Request $request): string
    {
        // (أ) query param أولاً — للتTesting
        $explicit = strtolower((string) $request->query('lang', ''));
        if (in_array($explicit, ['ar', 'en'], true)) {
            return $explicit;
        }

        // (ب) Accept-Language header
        $header = (string) $request->header('Accept-Language', '');
        $primary = strtolower(substr(trim(explode(',', $header)[0]), 0, 2));
        if (in_array($primary, ['ar', 'en'], true)) {
            return $primary;
        }

        // (ج) fallback من config
        return (string) config('app.locale', 'ar');
    }

    private function isAdminUser(Request $request): bool
    {
        $user = $request->user();
        if (! $user) {
            return false;
        }

        // الدور admin موجود في users table أو عبر relation
        return method_exists($user, 'isAdmin') && $user->isAdmin();
    }
}