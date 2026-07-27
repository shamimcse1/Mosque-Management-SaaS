<?php

namespace App\Modules\Platform\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Entitlement\Models\Subscription;
use App\Modules\Member\Models\Member;
use App\Modules\Tenancy\Models\Tenant;
use Illuminate\View\View;

class PlatformDashboardController extends Controller
{
    public function __invoke(): View
    {
        // No tenant context on the central domain, so these queries are global.
        $byStatus = Tenant::query()
            ->selectRaw('status, count(*) as c')
            ->groupBy('status')
            ->pluck('c', 'status');

        // Naive MRR: sum of active subscriptions' monthly plan price.
        $mrr = Subscription::query()
            ->where('status', 'active')
            ->join('subscription_plans', 'subscription_plans.id', '=', 'subscriptions.plan_id')
            ->sum('subscription_plans.price_monthly');

        return view('platform.dashboard', [
            'total'     => Tenant::count(),
            'active'    => $byStatus[Tenant::STATUS_ACTIVE] ?? 0,
            'trial'     => $byStatus[Tenant::STATUS_TRIAL] ?? 0,
            'suspended' => $byStatus[Tenant::STATUS_SUSPENDED] ?? 0,
            'members'   => Member::count(),
            'mrr'       => $mrr,
            'recent'    => Tenant::latest()->take(5)->get(),
        ]);
    }
}
