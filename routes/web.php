<?php

use App\Http\Controllers\ProfileController;
use App\Modules\Access\Http\Controllers\RoleController;
use App\Modules\Access\Http\Controllers\UserController as TenantUserController;
use App\Modules\Announcement\Http\Controllers\AnnouncementController;
use App\Modules\Audit\Http\Controllers\ActivityLogController;
use App\Modules\Settings\Http\Controllers\SettingsController;
use App\Modules\Asset\Http\Controllers\AssetController;
use App\Modules\Asset\Http\Controllers\MaintenanceController;
use App\Modules\Donation\Http\Controllers\CampaignController;
use App\Modules\Donation\Http\Controllers\DonationController;
use App\Modules\Donation\Http\Controllers\ZakatController;
use App\Modules\Finance\Http\Controllers\ExpenseController;
use App\Modules\Finance\Http\Controllers\FinanceReportController;
use App\Modules\Education\Http\Controllers\ClassController;
use App\Modules\Education\Http\Controllers\ExamController;
use App\Modules\Education\Http\Controllers\FeeController;
use App\Modules\Education\Http\Controllers\ResultController;
use App\Modules\Education\Http\Controllers\StudentController;
use App\Modules\Education\Http\Controllers\TeacherController;
use App\Modules\Event\Http\Controllers\EventController;
use App\Modules\Event\Http\Controllers\RegistrationController;
use App\Modules\Janazah\Http\Controllers\JanazahController;
use App\Modules\Finance\Http\Controllers\IncomeController;
use App\Modules\Member\Http\Controllers\FamilyController;
use App\Modules\Member\Http\Controllers\MemberController;
use App\Modules\MosqueProfile\Http\Controllers\MosqueProfileController;
use App\Modules\Nikah\Http\Controllers\NikahController;
use App\Modules\Nikah\Http\Controllers\WitnessController;
use App\Modules\Notification\Http\Controllers\NotificationController;
use App\Modules\Prayer\Http\Controllers\PrayerController;
use App\Modules\Reports\Http\Controllers\ReportsController;
use App\Modules\PublicSite\Http\Controllers\PrayerGuideController;
use App\Modules\PublicSite\Http\Controllers\PublicSiteController;
use App\Modules\PublicSite\Http\Controllers\RootController;
use App\Modules\PublicSite\Http\Controllers\SubmissionController;
use App\Modules\Staff\Http\Controllers\AttendanceController;
use App\Modules\Staff\Http\Controllers\LeaveController;
use App\Modules\Staff\Http\Controllers\SalaryController;
use App\Modules\Staff\Http\Controllers\StaffController;
use App\Modules\Billing\Http\Controllers\Admin\CouponController;
use App\Modules\Billing\Http\Controllers\Admin\InvoiceController as AdminInvoiceController;
use App\Modules\Billing\Http\Controllers\TenantBillingController;
use App\Modules\Platform\Http\Controllers\OnboardingController;
use App\Modules\Platform\Http\Controllers\PlatformAccountController;
use App\Modules\Platform\Http\Controllers\PlatformDashboardController;
use App\Modules\Platform\Http\Controllers\TenantController;
use Illuminate\Support\Facades\Route;

// Host-aware landing: central marketing, or a mosque's public home.
Route::get('/', [RootController::class, 'index'])->name('root');

// Web portal SPA — token-authenticated (consumes /api/v1), host-agnostic.
Route::view('/app', 'portal')->name('portal');

// Host-aware SEO endpoints (per-mosque robots + sitemap).
Route::get('/robots.txt', [RootController::class, 'robots'])->name('public.robots');
Route::get('/sitemap.xml', [RootController::class, 'sitemap'])->name('public.sitemap');

// Public mosque website (tenant subdomain, no auth), gated by the website feature.
// Paths are chosen to not collide with the authenticated app on the same host.
Route::middleware(['tenant', 'feature:website.public'])->group(function () {
    Route::get('/prayer-times', [PublicSiteController::class, 'prayers'])->name('public.prayers');
    Route::get('/donate', [PublicSiteController::class, 'donate'])->name('public.donate');
    // Public content pages (paths avoid colliding with the authenticated app).
    Route::get('/whats-on', [PublicSiteController::class, 'events'])->name('public.events');
    Route::get('/notices', [PublicSiteController::class, 'news'])->name('public.news');
    Route::get('/janazah-notices', [PublicSiteController::class, 'janazah'])->name('public.janazah');
    Route::get('/team', [PublicSiteController::class, 'team'])->name('public.team');
    Route::get('/madrasah', [PublicSiteController::class, 'madrasah'])->name('public.madrasah');
    Route::get('/zakat', [PublicSiteController::class, 'zakat'])->name('public.zakat');
    Route::get('/prayer-timetable', [PublicSiteController::class, 'timetable'])->name('public.timetable');
    Route::get('/prayer-guide', [PublicSiteController::class, 'guide'])->name('public.guide');
    Route::get('/funeral-guide', [PublicSiteController::class, 'janazahGuide'])->name('public.janazah_guide');

    // Public forms (GET page + POST submit). Submissions land in the admin inbox.
    Route::get('/contact', [PublicSiteController::class, 'contact'])->name('public.contact');
    Route::post('/contact', [PublicSiteController::class, 'submitContact'])->name('public.contact.submit');
    Route::get('/nikah-request', [PublicSiteController::class, 'nikahRequest'])->name('public.nikah_request');
    Route::post('/nikah-request', [PublicSiteController::class, 'submitNikahRequest'])->name('public.nikah_request.submit');
    Route::get('/volunteer', [PublicSiteController::class, 'volunteer'])->name('public.volunteer');
    Route::post('/volunteer', [PublicSiteController::class, 'submitVolunteer'])->name('public.volunteer.submit');
    Route::post('/subscribe', [PublicSiteController::class, 'subscribe'])->name('public.subscribe');

    // Fundraising + Islamic utilities.
    Route::get('/fundraising', [PublicSiteController::class, 'campaigns'])->name('public.campaigns');
    Route::get('/qibla', [PublicSiteController::class, 'qibla'])->name('public.qibla');
    Route::get('/calendar', [PublicSiteController::class, 'calendar'])->name('public.calendar');
    Route::get('/live', [PublicSiteController::class, 'live'])->name('public.live');
});

// Two-factor login challenge (reached mid-login; user not yet fully authed).
Route::get('/two-factor-challenge', [\App\Http\Controllers\Auth\TwoFactorChallengeController::class, 'create'])->name('two-factor.challenge');
Route::post('/two-factor-challenge', [\App\Http\Controllers\Auth\TwoFactorChallengeController::class, 'store'])->name('two-factor.challenge.store');

/*
 * Public self-service mosque signup (central/marketing domain).
 */
Route::middleware('guest')->group(function () {
    Route::get('/signup', [OnboardingController::class, 'show'])->name('onboarding.show');
    Route::post('/signup', [OnboardingController::class, 'store'])->name('onboarding.store');
});

/*
 * Platform control plane (Super Admin). Central domain, NOT tenant-scoped.
 */
Route::prefix('admin')->name('platform.')->middleware(['auth', 'platform'])->group(function () {
    Route::get('/', PlatformDashboardController::class)->name('dashboard');

    Route::get('tenants', [TenantController::class, 'index'])->name('tenants.index');
    Route::get('tenants/create', [TenantController::class, 'create'])->name('tenants.create');
    Route::post('tenants', [TenantController::class, 'store'])->name('tenants.store');
    Route::get('tenants/{tenant}', [TenantController::class, 'show'])->name('tenants.show');
    Route::get('tenants/{tenant}/edit', [TenantController::class, 'edit'])->name('tenants.edit');
    Route::put('tenants/{tenant}', [TenantController::class, 'update'])->name('tenants.update');
    Route::delete('tenants/{tenant}', [TenantController::class, 'destroy'])->name('tenants.destroy');
    Route::post('tenants/{tenant}/suspend', [TenantController::class, 'suspend'])->name('tenants.suspend');
    Route::post('tenants/{tenant}/activate', [TenantController::class, 'activate'])->name('tenants.activate');
    Route::post('tenants/{tenant}/donate-toggle', [TenantController::class, 'toggleDonate'])->name('tenants.donate-toggle');

    // Billing — invoices & coupons (platform side).
    Route::get('invoices', [AdminInvoiceController::class, 'index'])->name('invoices.index');
    Route::get('invoices/create', [AdminInvoiceController::class, 'create'])->name('invoices.create');
    Route::post('invoices', [AdminInvoiceController::class, 'store'])->name('invoices.store');
    Route::get('invoices/{invoice}', [AdminInvoiceController::class, 'show'])->name('invoices.show');
    Route::post('invoices/{invoice}/mark-paid', [AdminInvoiceController::class, 'markPaid'])->name('invoices.mark_paid');

    Route::get('coupons', [CouponController::class, 'index'])->name('coupons.index');
    Route::post('coupons', [CouponController::class, 'store'])->name('coupons.store');
    Route::put('coupons/{coupon}', [CouponController::class, 'update'])->name('coupons.update');
    Route::delete('coupons/{coupon}', [CouponController::class, 'destroy'])->name('coupons.destroy');

    // The admin's own account — the tenant profile/notification routes are
    // behind `tenant` middleware and 404 on the central domain.
    Route::get('profile', [PlatformAccountController::class, 'edit'])->name('profile.edit');
    Route::patch('profile', [PlatformAccountController::class, 'update'])->name('profile.update');

    Route::get('notifications', [PlatformAccountController::class, 'notifications'])->name('notifications.index');
    Route::post('notifications/read-all', [PlatformAccountController::class, 'readAll'])->name('notifications.read_all');
    Route::post('notifications/{id}/read', [PlatformAccountController::class, 'read'])->name('notifications.read');
    Route::put('notifications/prefs', [PlatformAccountController::class, 'updatePrefs'])->name('notifications.prefs');
});

/*
 * Tenant application. Every route here runs inside a resolved tenant workspace
 * (subdomain / custom domain). The `tenant` middleware sets the TenantContext
 * and the spatie team id before `auth` runs.
 */
Route::middleware(['tenant', 'auth', 'tenant.member'])->group(function () {
    Route::get('/dashboard', [\App\Http\Controllers\DashboardController::class, 'index'])->name('dashboard');

    // Members — gated by the plan feature, then per-action by permission.
    Route::middleware('feature:module.members')->group(function () {
        Route::get('members', [MemberController::class, 'index'])
            ->middleware('can:members.view')->name('members.index');
        Route::get('members/{member}/id-card', [MemberController::class, 'idCard'])
            ->middleware('can:members.view')->name('members.id-card');
        Route::get('members-import', [MemberController::class, 'importForm'])
            ->middleware('can:members.manage')->name('members.import.form');
        Route::post('members-import', [MemberController::class, 'import'])
            ->middleware('can:members.manage')->name('members.import');
        Route::get('members/create', [MemberController::class, 'create'])
            ->middleware('can:members.manage')->name('members.create');
        Route::post('members', [MemberController::class, 'store'])
            ->middleware('can:members.manage')->name('members.store');
        Route::get('members/{member}/edit', [MemberController::class, 'edit'])
            ->middleware('can:members.manage')->name('members.edit');
        Route::put('members/{member}', [MemberController::class, 'update'])
            ->middleware('can:members.manage')->name('members.update');
        Route::delete('members/{member}', [MemberController::class, 'destroy'])
            ->middleware('can:members.manage')->name('members.destroy');

        // Families / households
        Route::get('members-families', [FamilyController::class, 'index'])
            ->middleware('can:members.view')->name('members.families.index');
        Route::middleware('can:members.manage')->group(function () {
            Route::post('members-families', [FamilyController::class, 'store'])->name('members.families.store');
            Route::put('members-families/{family}', [FamilyController::class, 'update'])->name('members.families.update');
            Route::delete('members-families/{family}', [FamilyController::class, 'destroy'])->name('members.families.destroy');
        });
    });

    // Donations — gated by the plan feature, then per-action by permission.
    Route::middleware('feature:module.donations')->group(function () {
        Route::get('donations', [DonationController::class, 'index'])
            ->middleware('can:donations.view')->name('donations.index');
        Route::get('donations/zakat-calculator', [ZakatController::class, 'index'])
            ->middleware('can:donations.view')->name('donations.zakat');
        Route::get('donations/{donation}/receipt', [DonationController::class, 'receipt'])
            ->middleware('can:donations.view')->name('donations.receipt');
        Route::get('donations/create', [DonationController::class, 'create'])
            ->middleware('can:donations.manage')->name('donations.create');
        Route::post('donations', [DonationController::class, 'store'])
            ->middleware('can:donations.manage')->name('donations.store');
        Route::get('donations/{donation}/edit', [DonationController::class, 'edit'])
            ->middleware('can:donations.manage')->name('donations.edit');
        Route::put('donations/{donation}', [DonationController::class, 'update'])
            ->middleware('can:donations.manage')->name('donations.update');
        Route::delete('donations/{donation}', [DonationController::class, 'destroy'])
            ->middleware('can:donations.manage')->name('donations.destroy');

        // Fundraising campaigns (public site + admin management).
        Route::get('campaigns', [CampaignController::class, 'index'])
            ->middleware('can:donations.view')->name('campaigns.index');
        Route::get('campaigns/create', [CampaignController::class, 'create'])
            ->middleware('can:donations.manage')->name('campaigns.create');
        Route::post('campaigns', [CampaignController::class, 'store'])
            ->middleware('can:donations.manage')->name('campaigns.store');
        Route::get('campaigns/{campaign}/edit', [CampaignController::class, 'edit'])
            ->middleware('can:donations.manage')->name('campaigns.edit');
        Route::put('campaigns/{campaign}', [CampaignController::class, 'update'])
            ->middleware('can:donations.manage')->name('campaigns.update');
        Route::delete('campaigns/{campaign}', [CampaignController::class, 'destroy'])
            ->middleware('can:donations.manage')->name('campaigns.destroy');
    });

    // Finance — income & expense ledgers + Profit & Loss report.
    Route::middleware('feature:module.finance')->prefix('finance')->name('finance.')->group(function () {
        Route::get('report', [FinanceReportController::class, 'profitLoss'])
            ->middleware('can:finance.view')->name('reports.profit_loss');
        Route::get('report/pdf', [FinanceReportController::class, 'profitLossPdf'])
            ->middleware('can:finance.view')->name('reports.profit_loss_pdf');

        Route::middleware('can:finance.view')->get('incomes', [IncomeController::class, 'index'])->name('incomes.index');
        Route::middleware('can:finance.view')->get('expenses', [ExpenseController::class, 'index'])->name('expenses.index');

        Route::middleware('can:finance.manage')->group(function () {
            Route::get('incomes/create', [IncomeController::class, 'create'])->name('incomes.create');
            Route::post('incomes', [IncomeController::class, 'store'])->name('incomes.store');
            Route::get('incomes/{income}/edit', [IncomeController::class, 'edit'])->name('incomes.edit');
            Route::put('incomes/{income}', [IncomeController::class, 'update'])->name('incomes.update');
            Route::delete('incomes/{income}', [IncomeController::class, 'destroy'])->name('incomes.destroy');

            Route::get('expenses/create', [ExpenseController::class, 'create'])->name('expenses.create');
            Route::post('expenses', [ExpenseController::class, 'store'])->name('expenses.store');
            Route::get('expenses/{expense}/edit', [ExpenseController::class, 'edit'])->name('expenses.edit');
            Route::put('expenses/{expense}', [ExpenseController::class, 'update'])->name('expenses.update');
            Route::delete('expenses/{expense}', [ExpenseController::class, 'destroy'])->name('expenses.destroy');
        });
    });

    // Education — teachers, classes, students, fees, exams & results.
    Route::middleware('feature:module.education')->prefix('education')->name('education.')->group(function () {
        Route::middleware('can:education.view')->group(function () {
            Route::get('teachers', [TeacherController::class, 'index'])->name('teachers.index');
            Route::get('classes', [ClassController::class, 'index'])->name('classes.index');
            Route::get('students', [StudentController::class, 'index'])->name('students.index');
        });

        Route::middleware('can:education.manage')->group(function () {
            // Teachers
            Route::get('teachers/create', [TeacherController::class, 'create'])->name('teachers.create');
            Route::post('teachers', [TeacherController::class, 'store'])->name('teachers.store');
            Route::get('teachers/{teacher}/edit', [TeacherController::class, 'edit'])->name('teachers.edit');
            Route::put('teachers/{teacher}', [TeacherController::class, 'update'])->name('teachers.update');
            Route::delete('teachers/{teacher}', [TeacherController::class, 'destroy'])->name('teachers.destroy');

            // Classes (create before {class} so "create" isn't captured as an id)
            Route::get('classes/create', [ClassController::class, 'create'])->name('classes.create');
            Route::post('classes', [ClassController::class, 'store'])->name('classes.store');
            Route::get('classes/{class}/edit', [ClassController::class, 'edit'])->name('classes.edit');
            Route::put('classes/{class}', [ClassController::class, 'update'])->name('classes.update');
            Route::delete('classes/{class}', [ClassController::class, 'destroy'])->name('classes.destroy');
            Route::post('classes/{class}/exams', [ExamController::class, 'store'])->name('exams.store');
            Route::delete('classes/{class}/exams/{exam}', [ExamController::class, 'destroy'])->name('exams.destroy');

            // Students
            Route::get('students/create', [StudentController::class, 'create'])->name('students.create');
            Route::post('students', [StudentController::class, 'store'])->name('students.store');
            Route::get('students/{student}/edit', [StudentController::class, 'edit'])->name('students.edit');
            Route::put('students/{student}', [StudentController::class, 'update'])->name('students.update');
            Route::delete('students/{student}', [StudentController::class, 'destroy'])->name('students.destroy');
            Route::post('students/{student}/fees', [FeeController::class, 'store'])->name('fees.store');
            Route::delete('students/{student}/fees/{fee}', [FeeController::class, 'destroy'])->name('fees.destroy');

            // Exam results (marks entry)
            Route::get('exams/{exam}/results', [ResultController::class, 'edit'])->name('results.edit');
            Route::put('exams/{exam}/results', [ResultController::class, 'store'])->name('results.store');
        });

        // Show routes (viewable) registered after create to avoid id capture.
        Route::middleware('can:education.view')->group(function () {
            Route::get('classes/{class}', [ClassController::class, 'show'])->name('classes.show');
            Route::get('students/{student}', [StudentController::class, 'show'])->name('students.show');
        });
    });

    // Student Management System — the API web portal embedded in the admin shell.
    // Authorization (education.view OR education.self) is checked in the controller.
    Route::middleware('feature:module.education')
        ->get('/sms/{view?}', [\App\Modules\Education\Http\Controllers\SmsController::class, 'show'])
        ->name('sms');

    // Events — scheduling + capacity-limited registrations + attendance.
    Route::middleware('feature:module.events')->group(function () {
        Route::get('events', [EventController::class, 'index'])
            ->middleware('can:events.view')->name('events.index');
        Route::get('events/{event}', [EventController::class, 'show'])
            ->middleware('can:events.view')->name('events.show');

        Route::middleware('can:events.manage')->group(function () {
            Route::get('events-create', [EventController::class, 'create'])->name('events.create');
            Route::post('events', [EventController::class, 'store'])->name('events.store');
            Route::get('events/{event}/edit', [EventController::class, 'edit'])->name('events.edit');
            Route::put('events/{event}', [EventController::class, 'update'])->name('events.update');
            Route::delete('events/{event}', [EventController::class, 'destroy'])->name('events.destroy');

            Route::post('events/{event}/registrations', [RegistrationController::class, 'store'])->name('events.registrations.store');
            Route::post('events/{event}/registrations/{registration}/attendance', [RegistrationController::class, 'toggleAttendance'])->name('events.registrations.attendance');
            Route::delete('events/{event}/registrations/{registration}', [RegistrationController::class, 'destroy'])->name('events.registrations.destroy');
        });
    });

    // Assets — inventory + maintenance history + warranty tracking.
    Route::middleware('feature:module.assets')->group(function () {
        Route::get('assets', [AssetController::class, 'index'])
            ->middleware('can:assets.view')->name('assets.index');
        Route::get('assets/{asset}', [AssetController::class, 'show'])
            ->middleware('can:assets.view')->name('assets.show');

        Route::middleware('can:assets.manage')->group(function () {
            Route::get('assets-create', [AssetController::class, 'create'])->name('assets.create');
            Route::post('assets', [AssetController::class, 'store'])->name('assets.store');
            Route::get('assets/{asset}/edit', [AssetController::class, 'edit'])->name('assets.edit');
            Route::put('assets/{asset}', [AssetController::class, 'update'])->name('assets.update');
            Route::delete('assets/{asset}', [AssetController::class, 'destroy'])->name('assets.destroy');
            Route::post('assets/{asset}/maintenances', [MaintenanceController::class, 'store'])->name('assets.maintenances.store');
            Route::delete('assets/{asset}/maintenances/{maintenance}', [MaintenanceController::class, 'destroy'])->name('assets.maintenances.destroy');
        });
    });

    // Announcements — publish notices + optional notification blast.
    Route::middleware('feature:module.announcements')->group(function () {
        Route::get('announcements', [AnnouncementController::class, 'index'])
            ->middleware('can:announcements.view')->name('announcements.index');

        Route::middleware('can:announcements.manage')->group(function () {
            Route::get('announcements-create', [AnnouncementController::class, 'create'])->name('announcements.create');
            Route::post('announcements', [AnnouncementController::class, 'store'])->name('announcements.store');
            Route::get('announcements/{announcement}/edit', [AnnouncementController::class, 'edit'])->name('announcements.edit');
            Route::put('announcements/{announcement}', [AnnouncementController::class, 'update'])->name('announcements.update');
            Route::delete('announcements/{announcement}', [AnnouncementController::class, 'destroy'])->name('announcements.destroy');
            Route::post('announcements/{announcement}/publish', [AnnouncementController::class, 'publish'])->name('announcements.publish');
            Route::post('announcements/{announcement}/unpublish', [AnnouncementController::class, 'unpublish'])->name('announcements.unpublish');
        });
    });

    // Janazah — funeral & burial records.
    Route::middleware('feature:module.janazah')->group(function () {
        Route::get('janazah', [JanazahController::class, 'index'])
            ->middleware('can:janazah.view')->name('janazah.index');
        Route::get('janazah-guide', [JanazahController::class, 'guide'])
            ->middleware('can:janazah.view')->name('janazah.guide');

        Route::middleware('can:janazah.manage')->group(function () {
            Route::get('janazah-create', [JanazahController::class, 'create'])->name('janazah.create');
            Route::post('janazah', [JanazahController::class, 'store'])->name('janazah.store');
            Route::get('janazah/{janazah}/edit', [JanazahController::class, 'edit'])->name('janazah.edit');
            Route::put('janazah/{janazah}', [JanazahController::class, 'update'])->name('janazah.update');
            Route::delete('janazah/{janazah}', [JanazahController::class, 'destroy'])->name('janazah.destroy');
        });
    });

    // Nikah — marriage registration + witnesses + certificate PDF.
    Route::middleware('feature:module.nikah')->group(function () {
        Route::get('nikah', [NikahController::class, 'index'])
            ->middleware('can:nikah.view')->name('nikah.index');
        Route::get('nikah/{nikah}', [NikahController::class, 'show'])
            ->middleware('can:nikah.view')->name('nikah.show');
        Route::get('nikah/{nikah}/certificate', [NikahController::class, 'certificate'])
            ->middleware('can:nikah.view')->name('nikah.certificate');

        Route::middleware('can:nikah.manage')->group(function () {
            Route::get('nikah-create', [NikahController::class, 'create'])->name('nikah.create');
            Route::post('nikah', [NikahController::class, 'store'])->name('nikah.store');
            Route::get('nikah/{nikah}/edit', [NikahController::class, 'edit'])->name('nikah.edit');
            Route::put('nikah/{nikah}', [NikahController::class, 'update'])->name('nikah.update');
            Route::delete('nikah/{nikah}', [NikahController::class, 'destroy'])->name('nikah.destroy');
            Route::post('nikah/{nikah}/witnesses', [WitnessController::class, 'store'])->name('nikah.witnesses.store');
            Route::delete('nikah/{nikah}/witnesses/{witness}', [WitnessController::class, 'destroy'])->name('nikah.witnesses.destroy');
        });
    });

    // Staff — roster (quota-enforced) + payroll records + leave management.
    Route::middleware('feature:module.staff')->group(function () {
        Route::get('staff', [StaffController::class, 'index'])
            ->middleware('can:staff.view')->name('staff.index');
        Route::get('staff/{staff}', [StaffController::class, 'show'])
            ->middleware('can:staff.view')->name('staff.show');

        Route::middleware('can:staff.manage')->group(function () {
            Route::get('staff-create', [StaffController::class, 'create'])->name('staff.create');
            Route::post('staff', [StaffController::class, 'store'])->name('staff.store');
            Route::get('staff/{staff}/edit', [StaffController::class, 'edit'])->name('staff.edit');
            Route::put('staff/{staff}', [StaffController::class, 'update'])->name('staff.update');
            Route::delete('staff/{staff}', [StaffController::class, 'destroy'])->name('staff.destroy');

            // Payroll records
            Route::post('staff/{staff}/salaries', [SalaryController::class, 'store'])->name('staff.salaries.store');
            Route::delete('staff/{staff}/salaries/{salary}', [SalaryController::class, 'destroy'])->name('staff.salaries.destroy');

            // Leave management
            Route::post('staff/{staff}/leaves', [LeaveController::class, 'store'])->name('staff.leaves.store');
            Route::post('staff/{staff}/leaves/{leave}/approve', [LeaveController::class, 'approve'])->name('staff.leaves.approve');
            Route::post('staff/{staff}/leaves/{leave}/reject', [LeaveController::class, 'reject'])->name('staff.leaves.reject');
            Route::delete('staff/{staff}/leaves/{leave}', [LeaveController::class, 'destroy'])->name('staff.leaves.destroy');

            // Attendance
            Route::post('staff/{staff}/attendance', [AttendanceController::class, 'store'])->name('staff.attendance.store');
            Route::delete('staff/{staff}/attendance/{attendance}', [AttendanceController::class, 'destroy'])->name('staff.attendance.destroy');
        });
    });

    // Prayer — schedule (auto-calculated + Hijri) with manual overrides & settings.
    Route::middleware('feature:module.prayer')->prefix('prayer')->name('prayer.')->group(function () {
        Route::get('/', [PrayerController::class, 'index'])
            ->middleware('can:prayer.view')->name('index');

        Route::middleware('can:prayer.manage')->group(function () {
            Route::get('settings', [PrayerController::class, 'editSettings'])->name('settings');
            Route::put('settings', [PrayerController::class, 'updateSettings'])->name('settings.update');
            Route::post('override', [PrayerController::class, 'storeOverride'])->name('override.store');
            Route::delete('override', [PrayerController::class, 'destroyOverride'])->name('override.destroy');
        });
    });

    // Tenant-facing billing — the mosque views & pays its own subscription invoices.
    Route::middleware('can:settings.manage')->group(function () {
        Route::get('billing', [TenantBillingController::class, 'index'])->name('billing.index');
        Route::get('billing/{invoice}/pdf', [TenantBillingController::class, 'pdf'])->name('billing.pdf');
        Route::get('billing/{invoice}', [TenantBillingController::class, 'show'])->name('billing.show');
        Route::post('billing/{invoice}/pay', [TenantBillingController::class, 'pay'])->name('billing.pay');
    });

    // Reports — operational & financial, viewable as tables or CSV export.
    Route::middleware('can:reports.view')->prefix('reports')->name('reports.')->group(function () {
        Route::get('/', [ReportsController::class, 'index'])->name('index');
        Route::get('members', [ReportsController::class, 'members'])->name('members');
        Route::get('staff', [ReportsController::class, 'staff'])->name('staff');
        Route::get('donations', [ReportsController::class, 'donations'])->name('donations');
        Route::get('incomes', [ReportsController::class, 'incomes'])->name('incomes');
        Route::get('expenses', [ReportsController::class, 'expenses'])->name('expenses');
        Route::get('events', [ReportsController::class, 'events'])->name('events');
        Route::get('assets', [ReportsController::class, 'assets'])->name('assets');
    });

    // Mosque public profile (powers the public website).
    Route::middleware('can:settings.manage')->group(function () {
        Route::get('mosque-profile', [MosqueProfileController::class, 'edit'])->name('mosque-profile.edit');
        Route::put('mosque-profile', [MosqueProfileController::class, 'update'])->name('mosque-profile.update');

        // Public website enquiries inbox (contact, nikah, volunteer, newsletter).
        Route::middleware('feature:website.public')->group(function () {
            Route::get('website-messages', [SubmissionController::class, 'index'])->name('website.messages.index');
            Route::post('website-messages/{submission}/read', [SubmissionController::class, 'markRead'])->name('website.messages.read');
            Route::delete('website-messages/{submission}', [SubmissionController::class, 'destroy'])->name('website.messages.destroy');

            // Prayer Guide editor (path avoids the public /prayer-guide page).
            Route::get('guide-editor', [PrayerGuideController::class, 'index'])->name('prayer-guide.index');
            Route::post('guide-editor', [PrayerGuideController::class, 'store'])->name('prayer-guide.store');
            Route::post('guide-editor/load-defaults', [PrayerGuideController::class, 'loadDefaults'])->name('prayer-guide.load-defaults');
            Route::put('guide-editor/{step}', [PrayerGuideController::class, 'update'])->name('prayer-guide.update');
            Route::delete('guide-editor/{step}', [PrayerGuideController::class, 'destroy'])->name('prayer-guide.destroy');
        });

        // General workspace settings + audit trail.
        Route::get('settings', [SettingsController::class, 'edit'])->name('settings.general');
        Route::put('settings', [SettingsController::class, 'update'])->name('settings.general.update');
        Route::get('activity', [ActivityLogController::class, 'index'])->name('activity.index');
    });

    // Roles & permissions (dynamic, per-tenant).
    Route::middleware('can:roles.manage')->group(function () {
        Route::get('roles', [RoleController::class, 'index'])->name('access.roles.index');
        Route::get('roles/create', [RoleController::class, 'create'])->name('access.roles.create');
        Route::post('roles', [RoleController::class, 'store'])->name('access.roles.store');
        Route::get('roles/{role}/edit', [RoleController::class, 'edit'])->name('access.roles.edit');
        Route::put('roles/{role}', [RoleController::class, 'update'])->name('access.roles.update');
        Route::delete('roles/{role}', [RoleController::class, 'destroy'])->name('access.roles.destroy');
    });

    // Login users (staff accounts).
    Route::middleware('can:users.manage')->group(function () {
        Route::get('users', [TenantUserController::class, 'index'])->name('access.users.index');
        Route::get('users/create', [TenantUserController::class, 'create'])->name('access.users.create');
        Route::post('users', [TenantUserController::class, 'store'])->name('access.users.store');
        Route::get('users/{user}/edit', [TenantUserController::class, 'edit'])->name('access.users.edit');
        Route::put('users/{user}', [TenantUserController::class, 'update'])->name('access.users.update');
        Route::delete('users/{user}', [TenantUserController::class, 'destroy'])->name('access.users.destroy');
    });

    // Notifications — per-user in-app inbox + email preference.
    Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read_all');
    Route::post('notifications/{id}/read', [NotificationController::class, 'read'])->name('notifications.read');
    Route::put('notifications/prefs', [NotificationController::class, 'updatePrefs'])->name('notifications.prefs');

    // Two-factor authentication setup (any signed-in user).
    Route::get('/two-factor', [\App\Http\Controllers\Auth\TwoFactorController::class, 'show'])->name('two-factor.show');
    Route::post('/two-factor/enable', [\App\Http\Controllers\Auth\TwoFactorController::class, 'enable'])->name('two-factor.enable');
    Route::post('/two-factor/confirm', [\App\Http\Controllers\Auth\TwoFactorController::class, 'confirm'])->name('two-factor.confirm');
    Route::delete('/two-factor', [\App\Http\Controllers\Auth\TwoFactorController::class, 'disable'])->name('two-factor.disable');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
