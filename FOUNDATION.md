# Platform Foundation

A modular, multi-tenant SaaS foundation on Laravel 13. Three pillars — **Tenancy**,
**Entitlements**, and **RBAC** — are decoupled into self-contained modules under
`app/Modules`, driven by config, and reusable in any project by swapping the config
and plan data. Nothing below is mosque-specific; the domain modules build *on top* of it.

---

## 1. Architecture at a glance

| Concern | Decision | Where |
|---|---|---|
| Tenant isolation | Single DB, row-level `tenant_id` + global scope | `Modules/Tenancy` |
| Tenant routing | Subdomain, with custom-domain table for white-label | `ResolveTenant`, `domains` table |
| Plan gating | Config feature-registry → `plan_features` → per-tenant overrides | `Modules/Entitlement` |
| Roles | Fixed platform roles + dynamic per-tenant roles (spatie teams) | `Modules/Access`, `config/rbac.php` |

**Module layout** (each module owns its own `Models / Services / Http / Providers …`):

```
app/Modules/
├── Tenancy/       Tenant, Domain, BelongsToTenant, TenantScope, ResolveTenant,
│                  TenantContext, TenantProvisioner
├── Entitlement/   Plan, PlanFeature, PlanQuota, Subscription, TenantFeatureOverride,
│                  Entitlements (engine), CheckEntitlement, @feature directive
└── Access/        RoleProvisioner (seeds editable per-tenant role templates)
```

`App\` autoloads from `app/`, so `app/Modules/Tenancy/Models/Tenant.php`
is `App\Modules\Tenancy\Models\Tenant` with no extra autoload config.

---

## 2. The three pillars

### 2.1 Tenancy

- **`TenantContext`** (singleton) — the single source of truth for "who is the
  current tenant". Set by middleware; read by the global scope.
- **`BelongsToTenant`** trait — add to any tenant-owned model. It (a) registers
  `TenantScope` so every query is auto-filtered by the active tenant, and
  (b) auto-fills `tenant_id` on create. You never write `where('tenant_id', …)`.
- **`TenantScope`** — the global scope. No-op when no tenant is resolved (platform
  / console context). Bypass per-query with `Model::withoutTenant()`.
- **`ResolveTenant`** middleware (alias `tenant`) — resolves the tenant from the
  hostname (exact `domains` match, else subdomain slug), rejects suspended/unknown
  workspaces, and primes spatie's team id.
- **`TenantProvisioner`** — one transactional call that stands up a whole tenant:
  workspace + primary subdomain + plan subscription + seeded roles + admin user.

### 2.2 Entitlements

The engine that answers *"is this tenant allowed to…?"*. Resolution priority:

```
per-tenant override  >  plan feature/quota  >  deny-by-default
```

```php
$e = app(App\Modules\Entitlement\Services\Entitlements::class);
$e->can('module.education');            // bool — feature flag
$e->quota('members');                   // int  — limit (-1 = unlimited)
$e->withinQuota('members', $count);     // bool — is usage under the cap?
```

- `config/features.php` — the **registry** of every gateable feature & quota.
  Swap this file to reuse the engine in another product.
- `plan_features` / `plan_quotas` — which plan grants what (seeded, editable).
- `tenant_feature_overrides` — bespoke per-tenant grants/limits.

### 2.3 RBAC

- **Platform roles** (fixed): a `User` with `is_platform_admin = true` and
  `tenant_id = null` is Super Admin / Support.
- **Tenant roles** (dynamic): spatie/laravel-permission with teams enabled
  (`team_id = tenant_id`). Each tenant gets its own **editable** copy of the
  templates in `config/rbac.php`, seeded by `RoleProvisioner` on creation.
- Always set the team id before role checks in non-HTTP contexts:
  `app(PermissionRegistrar::class)->setPermissionsTeamId($tenant->id);`
  (the `tenant` middleware does this automatically for web requests).

---

## 3. Config knobs (the reusable surface)

| File | Controls |
|---|---|
| `config/features.php` | Feature & quota registry — the gateable capabilities |
| `config/rbac.php` | Master permissions + default per-tenant role templates |
| `config/tenancy.php` | Central (non-tenant) domains, trial length & grace period |
| `config/permission.php` | spatie — `teams => true`, `team_foreign_key => team_id` |

---

## 4. Using the foundation

```php
// Gate a route by feature (403 if the plan doesn't include it):
Route::middleware(['tenant', 'feature:module.education'])
    ->group(fn () => require __DIR__.'/education.php');

// Gate UI in Blade:
@feature('donations.online')
    <x-donate-button />
@endfeature

// Enforce a quota before creating:
abort_unless(
    app(Entitlements::class)->withinQuota('members', Member::count()),
    403, 'Member limit reached for your plan.'
);

// Onboard a new tenant (self-signup, admin screen, console, tests):
app(TenantProvisioner::class)->provision(
    tenantData: ['name' => 'Al-Noor Mosque', 'slug' => 'al-noor'],
    adminData:  ['name' => 'Admin', 'email' => 'admin@al-noor.test', 'password' => '…'],
    plan:       Plan::where('slug', 'professional')->first(),
);
```

---

## 5. Recipe: add a new feature module

Say you're adding **Members**. Follow the same shape for any domain module.

**1 — Migration** (`database/migrations/…_create_members_table.php`). Add a
`tenant_id` FK on every tenant-owned table:

```php
Schema::create('members', function (Blueprint $table) {
    $table->id();
    $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
    $table->string('name');
    $table->string('phone')->nullable();
    $table->string('status')->default('active');
    $table->timestamps();
});
```

**2 — Model** (`app/Modules/Member/Models/Member.php`) — just add the trait:

```php
namespace App\Modules\Member\Models;

use App\Modules\Tenancy\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class Member extends Model
{
    use BelongsToTenant;               // auto-scope + auto-fill tenant_id

    protected $fillable = ['name', 'phone', 'status'];
}
```

`Member::all()` now returns only the current tenant's members; `Member::create([...])`
stamps `tenant_id` for you.

**3 — Register the feature** in `config/features.php` (already present for members),
and grant it in the relevant plans (`PlanSeeder` / `plan_features`).

**4 — Permissions** — add `members.view` / `members.manage` to `config/rbac.php`
(already present) and grant them to the right role templates.

**5 — Routes** — gate by feature and permission:

```php
Route::middleware(['tenant', 'auth', 'feature:module.members'])->group(function () {
    Route::get('/members', [MemberController::class, 'index'])
        ->middleware('can:members.view');
    Route::post('/members', [MemberController::class, 'store'])
        ->middleware('can:members.manage');
});
```

**6 — Enforce quota** in the controller's `store()` (see §4).

**7 — (Optional) Module service provider** if the module needs its own routes/
views/bindings — create `app/Modules/Member/Providers/MemberServiceProvider.php`
and register it in `bootstrap/providers.php`, mirroring the Tenancy/Entitlement providers.

That's the whole pattern: **trait for isolation, config for gating, middleware for enforcement.**

**Seeding per-tenant defaults (optional).** If a module needs default rows in
every new tenant (e.g. Donations seeds default categories), don't touch
`TenantProvisioner`. Instead listen for the `TenantProvisioned` event from your
module's service provider:

```php
// Modules/Donation/Providers/DonationServiceProvider.php  (boot)
Event::listen(TenantProvisioned::class, SeedDonationCategories::class);

// Modules/Donation/Listeners/SeedDonationCategories.php
$this->context->runAs($event->tenant, function () {
    foreach (config('donations.default_categories') as $i => $name) {
        DonationCategory::firstOrCreate(['name' => $name], ['sort_order' => $i + 1]);
    }
});
```

This keeps the Tenancy module unaware of downstream modules — each module wires
its own tenant-lifecycle behaviour. Reference implementations:

- **Member** — the minimal CRUD module (trait + quota enforcement).
- **Donation** — CRUD + `feature:module.donations` gating + DomPDF receipts +
  the event listener that seeds default categories.
- **Finance** — income & expense ledgers, plus a `ProfitLossReport` service that
  aggregates across modules (folds Donations into income) and a PDF export.
  Shows how a module can read from another module's data through the same
  tenant-scoped models.
- **Prayer** — a self-contained (offline) `PrayerTimeCalculator` (solar geometry,
  no external API), a `PrayerSchedule` that layers manual per-day overrides over
  the calculated times and applies Iqamah offsets, and Hijri dates via ext-intl.
  Shows a module with real domain logic beyond CRUD.
- **Staff** — roster with `max_staff` quota enforcement, plus child records
  (payroll payments, leave requests with an approve/reject workflow). Shows a
  parent/child module and a second quota-gated resource alongside Members.
- **Event** — event scheduling with capacity-limited registrations (member or
  guest) and attendance marking. Shows a parent/child module whose child insert
  is gated by a per-parent business rule (`Event::isFull()`).
- **Education** — the largest domain module: teachers, classes, students, monthly
  fee collection (unique per month), and exams with a bulk **marks-entry screen**
  that auto-computes letter grades. Shows a module with several inter-related
  entities (teacher → class → student → fee/result) and an upsert-style batch
  write (`ResultController` updates one result per student per exam).
- **Nikah** — marriage registration with per-side witnesses and a formal
  **certificate PDF** (DomPDF). Note: this module added its own permissions
  (`nikah.view/manage`) to `config/rbac.php` and granted them to the Imam
  template — the pattern for a module that needs new permissions is: add the keys
  to the RBAC config and grant them in the relevant role templates (they apply on
  the next tenant provision / role re-seed).
- **Announcement** — publish notices and optionally **blast a notification**
  (in-app + email) to the mosque's users. Fires an `AnnouncementPublished` event
  that the Notification module listens for — the *second* producer of
  notifications (after Billing), proving the notification layer is a shared
  service any module can feed by emitting an event.
- **Asset** — inventory with maintenance history (parent/child) and warranty
  tracking. Adds model-level domain helpers (`underWarranty()`, `totalCost()`
  aggregating purchase + maintenance spend) that keep computed state out of the
  controllers and views.
- **Janazah** — funeral & burial records (deceased details, Janazah prayer time,
  burial location, next of kin). Like Nikah, it adds its own `janazah.*`
  permissions to `config/rbac.php` and grants them to the Imam template.
- **Billing** — the monetization layer: coupons, invoices (with `InvoiceService`
  generating from a subscription + coupon), payments, and a pluggable
  `PaymentGateway` abstraction. `BillingService::pay()` runs an invoice through a
  gateway and, on success, activates the tenant + extends the subscription +
  burns the coupon. Ships a synchronous `ManualGateway` so the whole lifecycle is
  testable offline; Stripe/SSLCommerz/bKash/Nagad plug in by implementing the
  interface and registering in `config/billing.php`. Runs on **both** sides:
  Super-Admin manages invoices/coupons on the central domain (unscoped), tenants
  view/pay their own invoices on their subdomain (tenant-scoped) — one set of
  models, isolation handled by the global scope.

  **Recurring revenue** is automated by `SubscriptionLifecycle`, run daily via the
  `billing:run-cycle` command (scheduled in `BillingServiceProvider` at 02:00). It
  generates trial-conversion and renewal invoices `lead-days` before a cycle ends,
  and suspends tenants past their grace period / renewal without paying (dunning).
  It's idempotent (skips tenants with an outstanding pending invoice) and takes an
  injectable `now` for testing. This is the reusable **scheduled-command pattern**:
  put the logic in a service (testable with injected time), wrap it in a thin
  Command, and schedule it from the module's provider.
- **Notification** — unified in-app + email layer on Laravel's notification system.
  Billing fires domain events (`InvoiceRaised`, `TenantSuspended`); this module
  listens and notifies the tenant's admin users via the `database` channel
  (always) and `mail` (per-user `wantsEmail()` preference). Ships an in-app inbox
  (bell + unread badge, mark-read, email toggle). Billing has **zero** knowledge
  of notifications — the coupling is one-way through events, so notifications can
  be removed or replaced without touching billing. Notifications send
  synchronously; add `implements ShouldQueue` to a notification class to move
  delivery onto a worker.

---

## 6. Local commands

```bash
composer dump-autoload           # after adding module classes
php artisan migrate:fresh --seed # rebuild schema + plans + demo tenant
php artisan tinker               # exercise the engine manually
```

**Seeded demo data**
- Super Admin: `superadmin@mosqueapp.test` / `password` (platform, no tenant)
- Demo tenant: **Peace Central Mosque** at `peace.localhost`
- Mosque Admin: `admin@peace.test` / `password` (Professional plan)

---

## 7. Conventions

- Every tenant-owned table has `tenant_id`; every tenant-owned model uses `BelongsToTenant`.
- Platform-level models (Tenant, Plan, Subscription) are **not** tenant-scoped.
- Never hardcode plan logic in features — ask the `Entitlements` engine.
- Never hardcode role names in features — check **permissions** (`can:members.manage`),
  not roles, so tenants can freely rename/restructure roles.
- Feature & quota keys are dot-namespaced `<domain>.<capability>` and must exist in
  `config/features.php` before use.

---

## 8. Platform control plane & onboarding

Two entry points create tenants — both go through the single `TenantProvisioner`:

- **Super-Admin control plane** — `app/Modules/Platform`, routes under `/admin`
  (`platform.*`), guarded by `auth` + the `platform` middleware
  (`EnsurePlatformAdmin` → requires `is_platform_admin`). Runs on the central
  domain, is **not** tenant-scoped. Manage/create tenants, suspend/activate,
  soft-delete, and see platform stats (tenant counts, members, MRR).
- **Public self-signup** — `GET|POST /signup` (`OnboardingController`). Provisions
  the workspace, then redirects the new admin to their own subdomain to log in
  (sessions are per-host, so the cookie is not bridged across domains).

Post-login routing branches on user type: platform admins land on
`platform.dashboard`, tenant users on their subdomain `dashboard`
(see `AuthenticatedSessionController`). The shared nav (`layouts/navigation`)
shows platform vs tenant links based on `isPlatformAdmin()`.

**Central vs tenant hosts:** `config/tenancy.php` `central_domains` are the
non-tenant hosts (marketing, `/signup`, `/admin`). Any subdomain of a central
domain is treated as a tenant slug and resolved by the `tenant` middleware.
Host→tenant resolution lives in `TenantResolver` (shared by the `tenant`
middleware and the public root route), with `resolve()` and `isCentral()`.

## 9. Public website

Each mosque has a public, unauthenticated site on its own subdomain
(`app/Modules/PublicSite`), gated by the `website.public` feature:

- `RootController` handles `/` for every host *without* the tenant middleware
  (which would 404 the central domain): central → marketing, tenant + feature →
  public home, tenant without feature → login, unknown host → marketing.
- `PublicSiteController` serves `/prayer-times` and `/donate` under the
  `tenant` + `feature:website.public` middleware, reading the same tenant-scoped
  Prayer / Event / Donation / MosqueProfile models the admin app writes.
- Public paths are chosen to not collide with the authenticated app on the same
  host (`/prayer-times` not `/prayer`, `/donate` not `/donations`; events are
  shown on the home page rather than a colliding `/events`).
- `MosqueProfile` (one per tenant, created by a `TenantProvisioned` listener)
  supplies the public content and is edited by admins at `/mosque-profile`.
