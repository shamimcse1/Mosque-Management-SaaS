<?php

namespace App\Modules\Platform\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Billing\Models\Coupon;
use App\Modules\Billing\Models\Invoice;
use App\Modules\Entitlement\Models\Subscription;
use App\Modules\Member\Models\Member;
use App\Modules\Tenancy\Models\Tenant;
use Illuminate\View\View;

/**
 * Super Admin control-plane overview. There is no tenant context on the central
 * domain, so every query here is global (across all mosques). The view mirrors
 * the depth of the tenant dashboard: growth, revenue, billing health and the
 * retention watch-list all in one glance.
 */
class PlatformDashboardController extends Controller
{
    public function __invoke(): View
    {
        $monthStart = now()->startOfMonth();

        // Tenant counts by lifecycle status.
        $byStatus = Tenant::query()
            ->selectRaw('status, count(*) as c')
            ->groupBy('status')
            ->pluck('c', 'status');

        // Naive MRR: sum of active subscriptions' monthly plan price.
        $mrr = Subscription::query()
            ->where('status', 'active')
            ->join('subscription_plans', 'subscription_plans.id', '=', 'subscriptions.plan_id')
            ->sum('subscription_plans.price_monthly');

        // How active subscriptions split across plans (name => count).
        $planMix = Subscription::query()
            ->where('subscriptions.status', 'active')
            ->join('subscription_plans', 'subscription_plans.id', '=', 'subscriptions.plan_id')
            ->selectRaw('subscription_plans.name as name, count(*) as c')
            ->groupBy('subscription_plans.name')
            ->orderByDesc('c')
            ->pluck('c', 'name');

        // Billing health across every mosque.
        $collectedThisMonth = (float) Invoice::where('status', Invoice::STATUS_PAID)
            ->where('paid_at', '>=', $monthStart)
            ->sum('total');

        $outstanding = (float) Invoice::where('status', Invoice::STATUS_PENDING)->sum('total');

        $overdue = Invoice::where('status', Invoice::STATUS_PENDING)
            ->whereNotNull('due_at')
            ->where('due_at', '<', now())
            ->count();

        // Retention watch-list: trials expiring within a week.
        $trialsEndingSoon = Tenant::where('status', Tenant::STATUS_TRIAL)
            ->whereNotNull('trial_ends_at')
            ->whereBetween('trial_ends_at', [now(), now()->copy()->addDays(7)])
            ->orderBy('trial_ends_at')
            ->limit(5)
            ->get();

        return view('platform.dashboard', [
            'total'              => Tenant::count(),
            'active'             => $byStatus[Tenant::STATUS_ACTIVE] ?? 0,
            'trial'              => $byStatus[Tenant::STATUS_TRIAL] ?? 0,
            'suspended'          => $byStatus[Tenant::STATUS_SUSPENDED] ?? 0,
            'members'            => Member::count(),
            'mrr'                => $mrr,
            'newThisMonth'       => Tenant::where('created_at', '>=', $monthStart)->count(),
            'planMix'            => $planMix,
            'collectedThisMonth' => $collectedThisMonth,
            'outstanding'        => $outstanding,
            'overdue'            => $overdue,
            'activeCoupons'      => Coupon::where('is_active', true)->count(),
            'trialsEndingSoon'   => $trialsEndingSoon,
            'recentInvoices'     => Invoice::with('tenant')->latest()->limit(5)->get(),
            'recent'             => Tenant::latest()->take(5)->get(),
        ]);
    }
}
