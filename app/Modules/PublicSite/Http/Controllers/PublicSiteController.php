<?php

namespace App\Modules\PublicSite\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Announcement\Models\Announcement;
use App\Modules\Donation\Models\Campaign;
use App\Modules\Donation\Models\DonationCategory;
use App\Modules\Education\Models\EducationClass;
use App\Modules\Event\Models\Event;
use App\Modules\Janazah\Models\JanazahRecord;
use App\Modules\MosqueProfile\Models\MosqueProfile;
use App\Modules\Prayer\Models\PrayerSetting;
use App\Modules\Prayer\Services\PrayerSchedule;
use App\Modules\PublicSite\Models\PrayerGuideStep;
use App\Modules\PublicSite\Models\PublicSubmission;
use App\Modules\Staff\Models\Staff;
use App\Modules\Tenancy\Support\TenantContext;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * Public, unauthenticated mosque website. Runs inside a resolved tenant context
 * (set by the tenant middleware, or by RootController for the "/" landing) and
 * reads the same tenant-scoped models the admin app writes.
 */
class PublicSiteController extends Controller
{
    public function __construct(
        protected TenantContext $context,
        protected PrayerSchedule $scheduler,
    ) {}

    public function home(): View
    {
        return view('public.home', [
            'tenant'   => $this->context->get(),
            'profile'  => MosqueProfile::first(),
            'schedule' => $this->todaySchedule(),
            'events'   => $this->upcomingEvents(6),
        ]);
    }

    public function prayers(): View
    {
        return view('public.prayers', [
            'tenant'   => $this->context->get(),
            'schedule' => $this->todaySchedule(),
        ]);
    }

    public function donate(): View
    {
        $tenant = $this->context->get();

        // The donate section can be hidden per-tenant from the Super-Admin panel.
        abort_unless($tenant?->donate_public_visible, 404);

        return view('public.donate', [
            'tenant'     => $tenant,
            'profile'    => MosqueProfile::first(),
            'categories' => DonationCategory::where('is_active', true)->orderBy('sort_order')->get(),
        ]);
    }

    public function events(): View
    {
        $tenant = $this->context->get();
        abort_unless($tenant?->showsSection('events'), 404);

        return view('public.events', [
            'tenant' => $tenant,
            'events' => Event::where('status', 'published')
                ->where('starts_at', '>=', now())
                ->orderBy('starts_at')
                ->get(),
        ]);
    }

    public function news(): View
    {
        $tenant = $this->context->get();
        abort_unless($tenant?->showsSection('news'), 404);

        return view('public.news', [
            'tenant'        => $tenant,
            'announcements' => Announcement::published()->latest('published_at')->paginate(10),
        ]);
    }

    public function janazah(): View
    {
        $tenant = $this->context->get();
        abort_unless($tenant?->showsSection('janazah'), 404);

        return view('public.janazah', [
            'tenant'  => $tenant,
            'records' => JanazahRecord::where('status', 'scheduled')->orderBy('janazah_at')->get(),
        ]);
    }

    public function team(): View
    {
        $tenant = $this->context->get();
        abort_unless($tenant?->showsSection('team'), 404);

        return view('public.team', [
            'tenant' => $tenant,
            'staff'  => Staff::where('status', Staff::STATUS_ACTIVE)->orderBy('id')->get(),
        ]);
    }

    public function madrasah(): View
    {
        $tenant = $this->context->get();
        abort_unless($tenant?->showsSection('classes'), 404);

        $classes = EducationClass::with('teacher')
            ->withCount(['students' => fn ($q) => $q->where('status', 'active')])
            ->where('status', 'active')
            ->orderBy('name')
            ->get();

        return view('public.madrasah', [
            'tenant'       => $tenant,
            'profile'      => MosqueProfile::first(),
            'classes'      => $classes,
            'teacherCount' => $classes->pluck('teacher_id')->filter()->unique()->count(),
            'studentTotal' => $classes->sum('students_count'),
        ]);
    }

    public function zakat(): View
    {
        $tenant = $this->context->get();
        abort_unless($tenant?->showsSection('zakat'), 404);

        return view('public.zakat', ['tenant' => $tenant]);
    }

    public function timetable(): Response
    {
        $setting = PrayerSetting::first();
        abort_unless($setting, 404);

        $tz = $setting->timezone;
        $start = Carbon::now($tz)->startOfMonth();
        $days = [];
        for ($d = $start->copy(); $d->month === $start->month; $d->addDay()) {
            $days[] = $this->scheduler->forDate($setting, $d->copy());
        }

        $pdf = Pdf::loadView('public.prayer_timetable_pdf', [
            'tenant' => $this->context->get(),
            'month'  => $start,
            'days'   => $days,
        ]);

        return $pdf->download('prayer-timetable-'.$start->format('Y-m').'.pdf');
    }

    public function campaigns(): View
    {
        $tenant = $this->context->get();
        abort_unless($tenant?->showsSection('campaigns'), 404);

        return view('public.campaigns', [
            'tenant'    => $tenant,
            'campaigns' => Campaign::where('is_active', true)->orderBy('sort_order')->orderByDesc('id')->get(),
        ]);
    }

    public function guide(): View
    {
        $tenant = $this->context->get();
        abort_unless($tenant?->showsSection('guide'), 404);

        $rows = PrayerGuideStep::orderBy('sort_order')->orderBy('id')->get();
        $steps = $rows->isEmpty()
            ? collect(config('prayer_guide.steps'))                       // standard fallback
            : $rows->map(fn ($s) => [                                     // mosque's own steps
                'fig'     => $s->figure,
                'en'      => $s->en_name,
                'bn'      => $s->bn_name,
                'en_text' => $s->en_text,
                'bn_text' => $s->bn_text,
            ]);

        return view('public.guide', ['tenant' => $tenant, 'steps' => $steps]);
    }

    public function janazahGuide(): View
    {
        $tenant = $this->context->get();
        abort_unless($tenant?->showsSection('janazah_guide'), 404);

        return view('public.janazah_guide', ['tenant' => $tenant, 'steps' => config('janazah_guide.steps')]);
    }

    public function qibla(): View
    {
        $tenant = $this->context->get();
        abort_unless($tenant?->showsSection('qibla'), 404);

        $setting = PrayerSetting::first();
        $bearing = null;
        if ($setting && $setting->latitude !== null && $setting->longitude !== null) {
            $bearing = $this->qiblaBearing((float) $setting->latitude, (float) $setting->longitude);
        }

        return view('public.qibla', ['tenant' => $tenant, 'bearing' => $bearing]);
    }

    public function calendar(): View
    {
        $tenant = $this->context->get();
        abort_unless($tenant?->showsSection('calendar'), 404);

        $tz = PrayerSetting::first()?->timezone ?? config('app.timezone');
        $start = Carbon::now($tz)->startOfMonth();
        $days = [];
        for ($d = $start->copy(); $d->month === $start->month; $d->addDay()) {
            $days[] = [
                'date'  => $d->copy(),
                'hijri' => \App\Modules\Prayer\Support\HijriDate::format($d->copy(), $tz),
            ];
        }

        return view('public.calendar', ['tenant' => $tenant, 'month' => $start, 'days' => $days]);
    }

    public function live(): View
    {
        $tenant = $this->context->get();
        abort_unless($tenant?->showsSection('livestream'), 404);

        $profile = MosqueProfile::first();

        return view('public.live', [
            'tenant'  => $tenant,
            'embed'   => $this->embedUrl($profile?->livestream_url),
            'rawUrl'  => $profile?->livestream_url,
        ]);
    }

    /** Great-circle initial bearing from a point to the Kaaba, in degrees (0 = North). */
    protected function qiblaBearing(float $lat, float $lng): float
    {
        $kaabaLat = deg2rad(21.4225);
        $kaabaLng = deg2rad(39.8262);
        $lat = deg2rad($lat);
        $lng = deg2rad($lng);

        $dLng = $kaabaLng - $lng;
        $y = sin($dLng);
        $x = cos($lat) * tan($kaabaLat) - sin($lat) * cos($dLng);

        return fmod(rad2deg(atan2($y, $x)) + 360, 360);
    }

    /** Convert a YouTube/Facebook watch URL to an embeddable URL (or null). */
    protected function embedUrl(?string $url): ?string
    {
        if (! $url) {
            return null;
        }
        if (preg_match('~youtu\.be/([\w-]+)~', $url, $m) || preg_match('~youtube\.com/watch\?v=([\w-]+)~', $url, $m) || preg_match('~youtube\.com/live/([\w-]+)~', $url, $m)) {
            return 'https://www.youtube.com/embed/'.$m[1];
        }
        if (str_contains($url, 'youtube.com/embed/')) {
            return $url;
        }

        return null; // unknown provider — the view falls back to a link
    }

    // ---- Public forms -------------------------------------------------------

    public function contact(): View
    {
        abort_unless($this->context->get()?->showsSection('contact'), 404);

        return view('public.contact', ['tenant' => $this->context->get()]);
    }

    public function submitContact(Request $request): RedirectResponse
    {
        abort_unless($this->context->get()?->showsSection('contact'), 404);
        if ($request->filled('website')) {
            return back()->with('status', 'Thank you — your message has been sent.'); // honeypot
        }

        $data = $request->validate([
            'name'    => ['required', 'string', 'max:120'],
            'email'   => ['nullable', 'email', 'max:180'],
            'phone'   => ['nullable', 'string', 'max:40'],
            'subject' => ['nullable', 'string', 'max:160'],
            'message' => ['required', 'string', 'max:2000'],
        ]);

        PublicSubmission::create([
            'type'    => 'contact',
            'name'    => $data['name'],
            'email'   => $data['email'] ?? null,
            'phone'   => $data['phone'] ?? null,
            'message' => $data['message'],
            'data'    => ['subject' => $data['subject'] ?? null],
        ]);

        return back()->with('status', 'Thank you — your message has been sent.');
    }

    public function nikahRequest(): View
    {
        abort_unless($this->context->get()?->showsSection('nikah_request'), 404);

        return view('public.nikah_request', ['tenant' => $this->context->get()]);
    }

    public function submitNikahRequest(Request $request): RedirectResponse
    {
        abort_unless($this->context->get()?->showsSection('nikah_request'), 404);
        if ($request->filled('website')) {
            return back()->with('status', 'Your Nikah request has been received.');
        }

        $data = $request->validate([
            'name'           => ['required', 'string', 'max:120'],
            'phone'          => ['required', 'string', 'max:40'],
            'email'          => ['nullable', 'email', 'max:180'],
            'groom_name'     => ['nullable', 'string', 'max:120'],
            'bride_name'     => ['nullable', 'string', 'max:120'],
            'preferred_date' => ['nullable', 'date'],
            'message'        => ['nullable', 'string', 'max:2000'],
        ]);

        PublicSubmission::create([
            'type'    => 'nikah_request',
            'name'    => $data['name'],
            'email'   => $data['email'] ?? null,
            'phone'   => $data['phone'],
            'message' => $data['message'] ?? null,
            'data'    => [
                'groom_name'     => $data['groom_name'] ?? null,
                'bride_name'     => $data['bride_name'] ?? null,
                'preferred_date' => $data['preferred_date'] ?? null,
            ],
        ]);

        return back()->with('status', 'Your Nikah request has been received — we will contact you soon.');
    }

    public function volunteer(): View
    {
        abort_unless($this->context->get()?->showsSection('volunteer'), 404);

        return view('public.volunteer', ['tenant' => $this->context->get()]);
    }

    public function submitVolunteer(Request $request): RedirectResponse
    {
        abort_unless($this->context->get()?->showsSection('volunteer'), 404);
        if ($request->filled('website')) {
            return back()->with('status', 'Jazakallahu khayran — we will be in touch.');
        }

        $data = $request->validate([
            'name'    => ['required', 'string', 'max:120'],
            'phone'   => ['nullable', 'string', 'max:40'],
            'email'   => ['nullable', 'email', 'max:180'],
            'area'    => ['nullable', 'string', 'max:160'],
            'message' => ['nullable', 'string', 'max:2000'],
        ]);

        PublicSubmission::create([
            'type'    => 'volunteer',
            'name'    => $data['name'],
            'email'   => $data['email'] ?? null,
            'phone'   => $data['phone'] ?? null,
            'message' => $data['message'] ?? null,
            'data'    => ['area' => $data['area'] ?? null],
        ]);

        return back()->with('status', 'Jazakallahu khayran — we will be in touch about volunteering.');
    }

    public function subscribe(Request $request): RedirectResponse
    {
        abort_unless($this->context->get()?->showsSection('newsletter'), 404);
        if ($request->filled('website')) {
            return back()->with('status', 'You are subscribed. Jazakallahu khayran!');
        }

        $data = $request->validate(['email' => ['required', 'email', 'max:180']]);

        PublicSubmission::firstOrCreate(['type' => 'newsletter', 'email' => $data['email']]);

        return back()->with('status', 'You are subscribed. Jazakallahu khayran!');
    }

    protected function todaySchedule(): ?array
    {
        $setting = PrayerSetting::first();

        return $setting
            ? $this->scheduler->forDate($setting, Carbon::now($setting->timezone))
            : null;
    }

    protected function upcomingEvents(int $limit)
    {
        return Event::query()
            ->where('status', 'published')
            ->where('starts_at', '>=', now())
            ->orderBy('starts_at')
            ->limit($limit)
            ->get();
    }
}
