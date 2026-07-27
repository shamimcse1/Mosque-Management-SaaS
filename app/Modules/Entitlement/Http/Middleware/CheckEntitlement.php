<?php

namespace App\Modules\Entitlement\Http\Middleware;

use App\Modules\Entitlement\Services\Entitlements;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Route middleware guarding a feature. Register with alias `feature`:
 *
 *   Route::get('/education', ...)->middleware('feature:module.education');
 *
 * Aborts 403 when the active tenant's plan/overrides don't grant the feature.
 */
class CheckEntitlement
{
    public function __construct(protected Entitlements $entitlements) {}

    public function handle(Request $request, Closure $next, string $feature): Response
    {
        abort_unless(
            $this->entitlements->can($feature),
            403,
            'Your current plan does not include this feature.'
        );

        return $next($request);
    }
}
