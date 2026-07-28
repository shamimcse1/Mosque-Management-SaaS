<?php

namespace App\Http\Controllers\Auth\Concerns;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

trait RedirectsToWorkspace
{
    /**
     * Send a freshly-authenticated user to the right place: platform admins to
     * the control plane, portal roles (Teacher/Student/Parent) straight to the
     * Student Management System, everyone else to the tenant dashboard.
     */
    protected function redirectToWorkspace(Request $request, User $user): RedirectResponse
    {
        if ($user->isPlatformAdmin()) {
            return redirect()->intended(route('platform.dashboard'));
        }

        $landing = $this->landingPath($user);

        if ($host = $user->tenant?->domains()->where('is_primary', true)->value('hostname')) {
            $port = $request->getPort();
            $portPart = in_array($port, [80, 443, null], true) ? '' : ':'.$port;

            return redirect()->to($request->getScheme().'://'.$host.$portPart.$landing);
        }

        return redirect()->intended($landing);
    }

    /** Portal-first roles open the SMS dashboard; staff open the admin dashboard. */
    private function landingPath(User $user): string
    {
        // Roles are tenant-scoped (spatie teams); login runs on the central
        // domain where no tenant is resolved, so prime the team id first.
        if ($user->tenant_id !== null) {
            app(\Spatie\Permission\PermissionRegistrar::class)->setPermissionsTeamId($user->tenant_id);
        }

        return $user->hasAnyRole(['Teacher', 'Student', 'Parent'])
            ? '/sms/dashboard'
            : '/dashboard';
    }
}
