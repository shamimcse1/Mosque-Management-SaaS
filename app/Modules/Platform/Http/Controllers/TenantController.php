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
 * Super-Admin management of tenants. Uses the same TenantProvisioner as
 * self-signup, so owner-created and self-served mosques follow one path.
 */
class TenantController extends Controller
{
    public function __construct(protected TenantProvisioner $provisioner) {}

    public function index(Request $request): View
    {
        $tenants = Tenant::query()
            ->with('subscription.plan')
            ->when($request->string('q')->toString(), fn ($q, $term) =>
                $q->where('name', 'like', "%{$term}%")->orWhere('slug', 'like', "%{$term}%"))
            ->when($request->string('status')->toString(), fn ($q, $s) => $q->where('status', $s))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('platform.tenants.index', ['tenants' => $tenants]);
    }

    public function create(): View
    {
        return view('platform.tenants.create', ['plans' => Plan::where('is_active', true)->orderBy('sort_order')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name'           => ['required', 'string', 'max:255'],
            'slug'           => ['required', 'string', 'alpha_dash', 'max:63', 'unique:tenants,slug'],
            'plan_id'        => ['required', Rule::exists('subscription_plans', 'id')],
            'admin_name'     => ['required', 'string', 'max:255'],
            'admin_email'    => ['required', 'email', 'max:255', 'unique:users,email'],
            'admin_password' => ['required', 'string', 'min:8'],
        ]);

        $this->provisioner->provision(
            tenantData: ['name' => $data['name'], 'slug' => $data['slug']],
            adminData:  ['name' => $data['admin_name'], 'email' => $data['admin_email'], 'password' => $data['admin_password']],
            plan:       Plan::find($data['plan_id']),
        );

        return redirect()->route('platform.tenants.index')->with('status', "Mosque “{$data['name']}” created.");
    }

    public function show(Tenant $tenant): View
    {
        $tenant->load('subscription.plan', 'domains');

        return view('platform.tenants.show', ['tenant' => $tenant]);
    }

    public function edit(Tenant $tenant): View
    {
        $tenant->load('subscription');

        return view('platform.tenants.edit', [
            'tenant' => $tenant,
            'plans'  => Plan::where('is_active', true)->orderBy('sort_order')->get(),
        ]);
    }

    public function update(Request $request, Tenant $tenant): RedirectResponse
    {
        $data = $request->validate([
            'name'        => ['required', 'string', 'max:255'],
            'slug'        => ['required', 'string', 'alpha_dash', 'max:63', Rule::unique('tenants', 'slug')->ignore($tenant->id)],
            'plan_id'     => ['required', Rule::exists('subscription_plans', 'id')],
            'currency'    => ['required', 'string', 'size:3'],
            'locale'      => ['required', 'string', 'max:10'],
            'timezone'    => ['required', 'string', 'timezone'],
            'date_format' => ['nullable', 'string', 'max:20'],
        ]);

        $slugChanged = $data['slug'] !== $tenant->slug;

        $tenant->update([
            'name'        => $data['name'],
            'slug'        => $data['slug'],
            'currency'    => strtoupper($data['currency']),
            'locale'      => $data['locale'],
            'timezone'    => $data['timezone'],
            'date_format' => $data['date_format'] ?? $tenant->date_format,
        ]);

        // Keep the primary subdomain in sync when the slug changes.
        if ($slugChanged) {
            $central = config('tenancy.central_domains')[0] ?? 'localhost';
            $tenant->domains()->where('is_primary', true)->where('is_custom', false)
                ->update(['hostname' => $data['slug'].'.'.$central]);
        }

        // Point the tenant's current subscription at the chosen plan so entitlements re-resolve.
        $tenant->subscription?->update(['plan_id' => $data['plan_id']]);

        return redirect()->route('platform.tenants.show', $tenant)->with('status', "Mosque “{$tenant->name}” updated.");
    }

    public function suspend(Tenant $tenant): RedirectResponse
    {
        $tenant->update(['status' => Tenant::STATUS_SUSPENDED]);
        \App\Modules\Billing\Events\TenantSuspended::dispatch($tenant, 'manual');

        return back()->with('status', "“{$tenant->name}” suspended.");
    }

    public function activate(Tenant $tenant): RedirectResponse
    {
        $tenant->update(['status' => Tenant::STATUS_ACTIVE]);

        return back()->with('status', "“{$tenant->name}” activated.");
    }

    public function toggleDonate(Tenant $tenant): RedirectResponse
    {
        $tenant->update(['donate_public_visible' => ! $tenant->donate_public_visible]);

        $state = $tenant->donate_public_visible ? 'shown on' : 'hidden from';

        return back()->with('status', "Donate section {$state} “{$tenant->name}” public site.");
    }

    public function destroy(Tenant $tenant): RedirectResponse
    {
        // Soft delete (retention window) per Resolved Decision #7.
        $tenant->delete();

        return redirect()->route('platform.tenants.index')->with('status', "“{$tenant->name}” deleted.");
    }
}
