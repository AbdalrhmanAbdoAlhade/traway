<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        app()->setLocale($this->resolveLocale($request));

        // تحديد طلبات الإدارة والتشغيل من مساراتها.
        // المصادقة والصلاحيات تظل مسؤولية الـ Route Middleware.
        $isManagementRequest =
            $request->is('api/v1/admin/*')
            || $request->is('api/v1/company/*')
            || $request->is('api/v1/hotel/*')
            || $request->is('api/v1/partner/*');

        // الاسم القديم مستخدم داخل Resources الحالية.
        $request->attributes->set(
            'is_admin_request',
            $isManagementRequest
        );

        // الاسم الجديد للاستخدام المستقبلي.
        $request->attributes->set(
            'is_management_request',
            $isManagementRequest
        );

        return $next($request);
    }

    private function resolveLocale(Request $request): string
    {
        $explicit = strtolower((string) $request->query('lang', ''));

        if (in_array($explicit, ['ar', 'en'], true)) {
            return $explicit;
        }

        $header = (string) $request->header('Accept-Language', '');

        $primary = strtolower(
            substr(trim(explode(',', $header)[0]), 0, 2)
        );

        if (in_array($primary, ['ar', 'en'], true)) {
            return $primary;
        }

        return (string) config('app.locale', 'ar');
    }
}
