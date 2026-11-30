<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePermission
{
    public function handle(Request $request, Closure $next, string $module, string $action = 'view'): Response
    {
        if (! $request->user()?->hasPermission($module, $action)) {
            abort(403, 'غير مصرح لك بهذا الإجراء');
        }

        return $next($request);
    }
}
