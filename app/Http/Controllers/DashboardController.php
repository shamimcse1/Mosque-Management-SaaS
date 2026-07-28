<?php

namespace App\Http\Controllers;

use App\Modules\Announcement\Models\Announcement;
use App\Modules\Donation\Models\Donation;
use App\Modules\Entitlement\Services\Entitlements;
use App\Modules\Event\Models\Event;
use App\Modules\Finance\Models\Expense;
use App\Modules\Finance\Models\Income;
use App\Modules\Janazah\Models\JanazahRecord;
use App\Modules\Member\Models\Member;
use App\Modules\Prayer\Models\PrayerSetting;
use App\Modules\Prayer\Services\PrayerSchedule;
use App\Modules\Staff\Models\Staff;
use App\Modules\Tenancy\Support\TenantContext;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * Mosque Admin dashboard — an operational overview. Every widget is gated by the
 * module's plan entitlement AND the user's permission, so members only see what
 * their plan includes and their role allows.
 */
class DashboardController extends Controller
{
    public function __construct(
        protected Entitlements $entitlements,
        protected TenantContext $context,
        protected PrayerSchedule $scheduler,
    ) {}

    public function index(): View
    {
        $user = auth()->user();
        $tenant = $this->context->get();
        $monthStart = now()->startOfMonth();

        $can = fn (string $module, string $perm) => $this->entitlements->can($module) && $user->can($perm);

        $show = [
            'members'       => $can('module.members', 'members.view'),
            'staff'         => $can('module.staff', 'staff.view'),
            'donations'     => $can('module.donations', 'donations.view'),
            'finance'       => $can('module.finance', 'finance.view'),
            'events'        => $can('module.events', 'events.view'),
            'announcements' => $can('module.announcements', 'announcements.view'),
            'janazah'       => $can('module.janazah', 'janazah.view'),
            'prayer'        => $can('module.prayer', 'prayer.view'),
        ];

        $data = [
            'tenant'  => $tenant,
            'plan'    => $tenant?->subscription?->plan,
            'show'    => $show,
            'modules' => collect(config('features.features'))->filter(fn ($m, $k) => $this->entitlements->can($k)),
        ];

        if ($show['members']) {
            $data['memberUsed'] = Member::count();
            $data['memberLimit'] = $this->entitlements->quota('members');
        }

        if ($show['staff']) {
            $data['staffCount'] = Staff::where('status', Staff::STATUS_ACTIVE)->count();
        }

        if ($show['donations']) {
            $data['donationsMonth'] = (float) Donation::where('received_at', '>=', $monthStart)->sum('amount');
            $data['recentDonations'] = Donation::latest('received_at')->latest('id')->limit(5)->get();
        }

        if ($show['finance']) {
            $income = (float) Income::where('received_at', '>=', $monthStart)->sum('amount');
            $expense = (float) Expense::where('spent_at', '>=', $monthStart)->sum('amount');
            $donationIncome = $this->entitlements->can('module.donations')
                ? (float) Donation::where('received_at', '>=', $monthStart)->sum('amount')
                : 0.0;

            $data['finance'] = [
                'income'    => $income,
                'donations' => $donationIncome,
                'expense'   => $expense,
                'net'       => $income + $donationIncome - $expense,
            ];
        }

        if ($show['events']) {
            $data['upcomingEvents'] = Event::where('status', 'published')
                ->where('starts_at', '>=', now())->orderBy('starts_at')->limit(5)->get();
        }

        if ($show['announcements']) {
            $data['recentAnnouncements'] = Announcement::published()->latest('published_at')->limit(4)->get();
        }

        if ($show['janazah']) {
            $data['scheduledJanazah'] = JanazahRecord::where('status', 'scheduled')
                ->orderBy('janazah_at')->limit(4)->get();
        }

        if ($show['prayer']) {
            $setting = PrayerSetting::first();
            $data['prayerSchedule'] = $setting
                ? $this->scheduler->forDate($setting, Carbon::now($setting->timezone))
                : null;
        }

        return view('dashboard', $data);
    }
}
