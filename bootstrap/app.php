<?php

use App\Exceptions\BusinessRuleException;
use App\Exceptions\PriceChangedException;
use App\Exceptions\ProviderUnavailableException;
use App\Http\Middleware\AssignRequestId;
use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\EnsureAdminAccess;
use App\Http\Middleware\EnsureOrganizationContext;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(AssignRequestId::class);

        $middleware->alias([
            'account.active' => EnsureAccountIsActive::class,
            'platform.staff' => EnsureAdminAccess::class,
            'tenant' => EnsureOrganizationContext::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $error = function (string $code, string $message, Request $request, array $extra = []): array {
            return array_merge([
                'code' => $code,
                'message' => $message,
                'errors' => (object) [],
                'request_id' => $request->attributes->get('request_id'),
            ], $extra);
        };

        $exceptions->render(function (ValidationException $e, Request $request) use ($error) {
            return response()->json($error(
                'validation_failed',
                $e->getMessage(),
                $request,
                ['errors' => $e->errors()],
            ), 422);
        });

        $exceptions->render(function (AuthenticationException $e, Request $request) use ($error) {
            return response()->json($error('unauthenticated', 'Unauthenticated.', $request), 401);
        });

        $exceptions->render(function (AccessDeniedHttpException $e, Request $request) use ($error) {
            return response()->json($error('forbidden', $e->getMessage() ?: 'This action is unauthorized.', $request), 403);
        });

        $exceptions->render(function (ModelNotFoundException|NotFoundHttpException $e, Request $request) use ($error) {
            return response()->json($error('not_found', 'The requested resource was not found.', $request), 404);
        });

        $exceptions->render(function (BusinessRuleException $e, Request $request) use ($error) {
            return response()->json($error('business_rule', $e->getMessage(), $request), 422);
        });

        $exceptions->render(function (ProviderUnavailableException $e, Request $request) use ($error) {
            return response()->json($error('provider_unavailable', $e->getMessage(), $request, [
                'provider' => $e->provider,
                'available' => false,
            ]), 503);
        });

        $exceptions->render(function (PriceChangedException $e, Request $request) use ($error) {
            return response()->json($error('price_changed', $e->getMessage(), $request, [
                'quoted_total_cents' => $e->quotedTotalCents,
                'revalidated_total_cents' => $e->revalidatedTotalCents,
            ]), 409);
        });

        $exceptions->render(function (HttpExceptionInterface $e, Request $request) use ($error) {
            $status = $e->getStatusCode();
            $code = match ($status) {
                401 => 'unauthenticated',
                403 => 'forbidden',
                404 => 'not_found',
                405 => 'method_not_allowed',
                409 => 'conflict',
                429 => 'too_many_requests',
                default => 'http_error',
            };

            return response()->json($error($code, $e->getMessage() ?: 'Request failed.', $request), $status);
        });
    })->create();
