<?php

namespace App\Modules\Platform\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Entitlement\Models\Plan;
use App\Modules\Tenancy\Models\Tenant;
use App\Modules\Tenancy\Services\TenantProvisioner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Public self-service mosque signup. Lives on the central/marketing domain.
 * Reuses TenantProvisioner, then sends the new admin to their own subdomain to
 * log in (sessions are per-host, so we don't try to bridge the cookie).
 */
class OnboardingController extends Controller
{
    public function __construct(protected TenantProvisioner $provisioner) {}

    public function show(): View
    {
        return view('onboarding.signup', [
            'plans' => Plan::where('is_active', true)->orderBy('sort_order')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name'           => ['required', 'string', 'max:255'],
            'slug'           => ['required', 'string', 'alpha_dash', 'min:3', 'max:63', 'unique:tenants,slug'],
            'plan_id'        => ['required', Rule::exists('subscription_plans', 'id')],
            'admin_name'     => ['required', 'string', 'max:255'],
            'admin_email'    => ['required', 'email', 'max:255', 'unique:users,email'],
            'admin_password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $tenant = $this->provisioner->provision(
            tenantData: ['name' => $data['name'], 'slug' => $data['slug']],
            adminData:  ['name' => $data['admin_name'], 'email' => $data['admin_email'], 'password' => $data['admin_password']],
            plan:       Plan::find($data['plan_id']),
        );

        $central = config('tenancy.central_domains')[0] ?? $request->getHost();
        $loginUrl = $request->getScheme().'://'.$tenant->slug.'.'.$central
            .(($port = $request->getPort()) && ! in_array($port, [80, 443]) ? ':'.$port : '')
            .'/login';

        return redirect()->away($loginUrl)
            ->with('status', 'Your workspace is ready — please sign in.');
    }
}
