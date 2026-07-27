<?php

namespace App\Http\Controllers\Auth\Concerns;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

trait RedirectsToWorkspace
{
    /**
     * Send a freshly-authenticated user to the right place: platform admins to
     * the control plane, tenant users to their own subdomain dashboard.
     */
    protected function redirectToWorkspace(Request $request, User $user): RedirectResponse
    {
        if ($user->isPlatformAdmin()) {
            return redirect()->intended(route('platform.dashboard'));
        }

        if ($host = $user->tenant?->domains()->where('is_primary', true)->value('hostname')) {
            $port = $request->getPort();
            $portPart = in_array($port, [80, 443, null], true) ? '' : ':'.$port;

            return redirect()->to($request->getScheme().'://'.$host.$portPart.'/dashboard');
        }

        return redirect()->intended(route('dashboard', absolute: false));
    }
}
