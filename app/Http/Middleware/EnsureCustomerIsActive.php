<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * يتأكد أن العميل (auth:customer) نشط وغير موقوف ولم يطلب حذفًا.
 * يُستخدم بعد middleware auth:customer.
 *
 * العميل الذي طلب حذفًا:
 *  - يُسمح له فقط بالوصول إلى endpoints محددة (auth/logout، auth/me، profile في القراءة).
 *  - يُمنع من الحجز/التعديل/المفضلة/الدعم.
 *
 * العميل الموقوف:
 *  - يُمنع من كل شيء عدا logout (للخروج من الأجهزة الأخرى).
 */
class EnsureCustomerIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $customer = $request->user('customer');

        if (! $customer) {
            return response()->json([
                'message' => __('messages.unauthenticated'),
            ], 401);
        }

        // موقوف: يُسمح فقط بـ logout
        if ($customer->isSuspended()) {
            $allowed = ['customer.auth.logout'];
            if (! in_array($request->route()?->getName(), $allowed, true)) {
                return response()->json([
                    'message' => __('messages.account_suspended'),
                ], 403);
            }
        }

        // طلب حذف معلّق: يُسمح بـ logout + me فقط
        if ($customer->requestedDeletion()) {
            $allowed = ['customer.auth.logout', 'customer.auth.me'];
            if (! in_array($request->route()?->getName(), $allowed, true)) {
                return response()->json([
                    'message' => __('messages.customer_deletion_pending'),
                ], 403);
            }
        }

        return $next($request);
    }
}
