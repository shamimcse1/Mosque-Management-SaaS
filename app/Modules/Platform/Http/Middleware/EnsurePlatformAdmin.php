<?php

namespace App\Modules\Platform\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guards the platform control plane. Only users flagged is_platform_admin
 * (Super Admin / Support) may pass. These routes live on the central domain
 * and are deliberately NOT tenant-scoped.
 */
class EnsurePlatformAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(
            $request->user()?->isPlatformAdmin(),
            403,
            'Platform administrators only.'
        );

        return $next($request);
    }
}
