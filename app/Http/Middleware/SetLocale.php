<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $header = (string) $request->header('Accept-Language', 'ar');
        // Support "ar", "ar-EG", "en-US,en;q=0.9", etc.
        $primary = strtolower(substr(trim(explode(',', $header)[0]), 0, 2));

        app()->setLocale(in_array($primary, ['ar', 'en'], true) ? $primary : 'ar');

        return $next($request);
    }
}
