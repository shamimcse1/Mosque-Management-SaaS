<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'tenant'        => \App\Modules\Tenancy\Http\Middleware\ResolveTenant::class,
            'tenant.member' => \App\Modules\Tenancy\Http\Middleware\EnsureTenantMember::class,
            'tenant.api'    => \App\Modules\Tenancy\Http\Middleware\ResolveTenantForApi::class,
            'feature'       => \App\Modules\Entitlement\Http\Middleware\CheckEntitlement::class,
            'platform'      => \App\Modules\Platform\Http\Middleware\EnsurePlatformAdmin::class,
        ]);

        // Tenant must be resolved BEFORE route-model binding (SubstituteBindings)
        // and permission checks (Authorize) — otherwise the tenant global scope
        // is a no-op at bind time and {model} params could resolve across
        // tenants. Pin tenant middleware right after authentication.
        $middleware->priority([
            \Illuminate\Foundation\Http\Middleware\HandlePrecognitiveRequests::class,
            \Illuminate\Cookie\Middleware\EncryptCookies::class,
            \Illuminate\Session\Middleware\StartSession::class,
            \Illuminate\View\Middleware\ShareErrorsFromSession::class,
            \Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests::class,
            \App\Modules\Tenancy\Http\Middleware\ResolveTenant::class,
            \App\Modules\Tenancy\Http\Middleware\ResolveTenantForApi::class,
            \App\Modules\Tenancy\Http\Middleware\EnsureTenantMember::class,
            \Illuminate\Routing\Middleware\ThrottleRequests::class,
            \Illuminate\Routing\Middleware\ThrottleRequestsWithRedis::class,
            \Illuminate\Session\Middleware\AuthenticateSession::class,
            \Illuminate\Routing\Middleware\SubstituteBindings::class,
            \Illuminate\Auth\Middleware\Authorize::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Always JSON for the API; elsewhere honour standard content negotiation
        // (the React login posts with Accept: application/json and needs 422s).
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Shape API exceptions into the standard envelope.
        $exceptions->render(function (\Throwable $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            return \App\Support\Api\ApiExceptionRenderer::render($e);
        });
    })->create();
