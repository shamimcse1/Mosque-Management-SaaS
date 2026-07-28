# Mosque Management SaaS

A cloud-based, **multi-tenant** platform that lets many mosques run their daily
operations from one application. Each mosque gets its own isolated workspace on
its own subdomain; the platform owner manages tenants, plans, and billing from a
central control plane.

Built on **Laravel 13** with a modular architecture that is reusable as a generic
multi-tenant SaaS foundation. For the architecture and "how to add a module"
guide, see **[FOUNDATION.md](FOUNDATION.md)**.

---

## Features

**Platform (Super Admin)**
- Tenant management (create, edit, suspend/activate, soft-delete)
- Subscription plans, invoices & coupons
- Public self-service mosque signup
- Automated daily billing cycle (renewal invoices + dunning)

**Per-mosque modules** (each gated by the tenant's plan)
- **Prayer** — offline prayer-time calculation + manual override, Hijri dates, Iqamah offsets
- **Members**, **Staff** (payroll + leave), **Events** (capacity + attendance)
- **Education** — teachers, classes, students, fees, exams with auto-graded results
- **Donations**, **Finance** (income/expense ledger + P&L PDF)
- **Nikah** (certificate PDF), **Janazah**, **Assets** (maintenance + warranty)
- **Announcements** (in-app + email blast), **Notifications**, **Billing**
- **Public website** per mosque (home, prayer times, donate)

---

## Tech stack

| | |
|---|---|
| Backend | Laravel 13 (PHP 8.3+) |
| Frontend | Blade + Tailwind (Vite), Alpine.js (via Laravel Breeze) |
| Database | MySQL in production · SQLite for local/dev & tests |
| Auth | Laravel Breeze |
| Authorization | spatie/laravel-permission (tenant-scoped) |
| PDF | barryvdh/laravel-dompdf |
| Hijri dates | PHP `ext-intl` (Umm al-Qura) |

---

## Requirements

- **PHP 8.3+** with `ext-intl` enabled (required for Hijri dates)
- **Composer 2**
- **Node.js 18+** and npm
- A database — SQLite works out of the box; MySQL for production

---

## Installation

```bash
# 1. Install PHP & JS dependencies
composer install
npm install

# 2. Environment
cp .env.example .env        # if not already present
php artisan key:generate

# 3. Database — SQLite is the simplest for local dev
touch database/database.sqlite     # ensure the file exists
#   (or configure MySQL in .env: DB_CONNECTION=mysql, DB_DATABASE=..., etc.)

# 4. Create schema + demo data
php artisan migrate:fresh --seed

# 5. Build front-end assets
npm run build       # or: npm run dev   (watch mode)
```

### Key environment variables

```dotenv
# Comma-separated hosts that are NOT tenants (marketing site, /signup, /admin).
# Any subdomain of these is treated as a tenant slug.
CENTRAL_DOMAINS=localhost,mosqueapp.test

# Trial terms (Resolved Decision #8)
TENANT_TRIAL_DAYS=14
TENANT_GRACE_DAYS=7

# Billing
BILLING_DEFAULT_GATEWAY=manual
BILLING_INVOICE_PREFIX=INV

# Mail — "log" writes to storage/logs (safe for dev; no email is actually sent)
MAIL_MAILER=log
```

---

## Running locally

```bash
php artisan serve      # serves http://localhost:8000
```

Because the app is multi-tenant by **subdomain**, you access it via hostnames:

| URL | What it serves |
|---|---|
| `http://localhost:8000` | Central marketing page |
| `http://localhost:8000/signup` | Public mosque self-signup |
| `http://localhost:8000/admin` | Super-Admin control plane |
| `http://peace.localhost:8000` | The demo mosque's **public website** |
| `http://peace.localhost:8000/dashboard` | The demo mosque's **admin app** |

> **Subdomain resolution:** Chrome resolves `*.localhost` to `127.0.0.1`
> automatically. For Safari/Firefox, add `127.0.0.1 peace.localhost` to
> `/etc/hosts`. In production, point a wildcard DNS record
> (`*.yourdomain.com`) at the server.

### Demo credentials (created by the seeder)

All demo accounts use the password **`password`**.

**Blade web apps** (session login, by subdomain):

| Role | Where to sign in | Email |
|---|---|---|
| Platform Super Admin | `localhost:8000/admin` | `superadmin@mosqueapp.test` |
| Mosque Admin | `peace.localhost:8000/dashboard` | `admin@peace.test` |

**Web portal & mobile API** — the token-based SPA at **`localhost:8000/app`**
(same credentials work for `POST /api/v1/auth/login`; the workspace is resolved
from the token). The portal is role-aware, so each account lands on its own set
of screens:

| Role | Email | Sees |
|---|---|---|
| Mosque Admin | `admin@peace.test` | Everything — students, admissions, academics, fees, dashboards |
| Teacher | `teacher@peace.test` | Assigned classes, mark attendance, grade assignments |
| Student | `student@peace.test` | Own attendance, timetable, results, assignments, fees |
| Parent | `parent@peace.test` | Their children's attendance, results and fees |
| Accountant | *(assign the `Accountant` role to any user)* | Fee collection + reports |

> The `Mosque Admin` account also works in the portal (its role grants full
> access). `Accountant` isn't pre-seeded — create a user and assign the role, or
> use the admin account to try the fee-collection screens.

The demo tenant **"Peace Central Mosque"** is on the Professional plan and comes
pre-loaded with members, staff, donations, finance entries, prayer settings,
events, classes/students (with teacher/parent portal accounts linked), a nikah
record, assets, announcements, and an invoice.

---

## Testing

```bash
php artisan test
```

The suite (126 tests) covers tenant isolation, plan/feature gating, quota
enforcement, the billing lifecycle, prayer-time calculation, PDF generation, and
every module's core behaviour. Tests run against an in-memory SQLite database and
require no external services.

---

## Background jobs (billing automation)

The daily billing cycle generates renewal/trial invoices and suspends overdue
tenants. Run it ad-hoc:

```bash
php artisan billing:run-cycle
```

In production, run Laravel's scheduler from cron so it fires automatically:

```cron
* * * * * cd /path-to-app && php artisan schedule:run >> /dev/null 2>&1
```

For local testing you can run the scheduler in the foreground:

```bash
php artisan schedule:work
```

Notifications send synchronously by default. To move email delivery onto a
worker, add `implements ShouldQueue` to the notification classes and run
`php artisan queue:work`.

---

## Project layout

```
app/
├── Modules/                 # Self-contained domain modules (the codebase's core)
│   ├── Tenancy/             # Multi-tenancy: Tenant, BelongsToTenant, ResolveTenant…
│   ├── Entitlement/         # Plan → feature/quota engine
│   ├── Access/              # RBAC role provisioning
│   ├── Billing/ Notification/ Platform/ PublicSite/ MosqueProfile/
│   └── Prayer/ Member/ Staff/ Event/ Education/ Donation/ Finance/
│       Nikah/ Janazah/ Announcement/ Asset/
config/
├── features.php             # Gateable feature & quota registry
├── rbac.php                 # Permissions + default role templates
├── tenancy.php  billing.php  prayer.php  finance.php  donations.php
routes/web.php               # All routes (central, platform, tenant, public)
FOUNDATION.md                # Architecture + "how to add a module" guide
```

To add a new module, follow the recipe in **[FOUNDATION.md § 5](FOUNDATION.md)**:
migration with `tenant_id` → model with `BelongsToTenant` → register the feature
in `config/features.php` → gate routes with `feature:` + `can:` middleware.

---

## Deployment notes

- Use **MySQL** and set the DB env vars; run `php artisan migrate --force`.
- Set `APP_ENV=production`, `APP_DEBUG=false`, and a strong `APP_KEY`.
- Configure a real mailer (`MAIL_MAILER=smtp`) and, for online payments, add a
  real gateway driver in `config/billing.php` (see FOUNDATION.md § 8).
- Point wildcard DNS `*.yourdomain.com` at the server and set
  `CENTRAL_DOMAINS=yourdomain.com`. For shared cross-subdomain login sessions,
  set `SESSION_DOMAIN=.yourdomain.com`.
- Cache config/routes/views (`php artisan config:cache route:cache view:cache`)
  and run the scheduler via cron.
