# Student Management System — Mobile API (v1)

Token-authenticated JSON API for the Education module, consumed by the mobile app.
Base URL: `/api/v1`. Auth: **Laravel Sanctum** bearer tokens.

## Conventions

**Headers**
```
Accept: application/json
Authorization: Bearer <token>          # all protected routes
X-Tenant: <mosque-slug>                # only public routes that need a workspace
```

**Response envelope** — every response, success or error:
```json
{ "success": true,  "message": "…", "data": { … } }        // 2xx
{ "success": false, "message": "…", "errors": { … } }      // 4xx / 5xx
```
List endpoints add a `meta` block: `{ current_page, per_page, total, last_page }`.

**Errors**: `401` unauthenticated · `403` forbidden / wrong workspace · `404` not found ·
`422` validation (`errors` keyed by field) · `400` missing tenant context.

**Tenant scoping**: the workspace is derived from the authenticated user's token.
Every record is isolated per mosque; cross-tenant access returns `404`.

## Roles & permissions

| Role | Key permissions | Can do |
|------|-----------------|--------|
| **Mosque Admin** | `*` | Everything |
| **Teacher** | `education.view`, `education.teach` | View academics; mark attendance; enter marks; author/grade assignments; post class notices |
| **Accountant** | `education.view`, `education.fees` | Manage fees, payments, fee reports |
| **Student** | `education.self` | Own profile/attendance/timetable/results/assignments/fees; submit assignments |
| **Parent** | `education.self` | Their children's data (read-only) |

Actors are `users` linked to their domain record via `students.user_id`,
`guardians.user_id`, `teachers.user_id`.

---

## Auth

| Method | Endpoint | Access |
|--------|----------|--------|
| POST | `/auth/login` | public — `{ email, password, device_name? }` → `{ token, token_type, user }` |
| GET | `/auth/me` | token |
| POST | `/auth/logout` | token (revokes current token) |

```jsonc
// POST /api/v1/auth/login
{ "email": "admin@peace.test", "password": "secret" }
// 200
{ "success": true, "message": "Logged in.", "data": {
  "token": "12|abc…", "token_type": "Bearer",
  "user": { "id": 1, "name": "Admin", "email": "…", "tenant_id": 1, "roles": ["Mosque Admin"] } } }
```

## Students · Guardians · Admissions  (Phase 1)

| Method | Endpoint | Access |
|--------|----------|--------|
| GET | `/students` — `?q=&class_id=&status=&session=&gender=&per_page=` | education.view |
| POST | `/students` | education.manage |
| GET/PUT/DELETE | `/students/{student}` | view / manage |
| POST | `/students/{student}/archive` | manage |
| POST/DELETE | `/students/{student}/guardians[/{guardian}]` | manage |
| POST/DELETE | `/students/{student}/documents[/{document}]` (multipart `file`) | manage |
| GET/POST | `/guardians`, `/guardians/{guardian}` (GET/PUT/DELETE) | view / manage |
| POST | `/admissions/apply` — **public** (needs `X-Tenant`) | public |
| GET | `/admissions`, `/admissions/{admission}` | manage |
| POST | `/admissions/{admission}/approve` · `/reject` · `/enroll` | manage |

## Academic structure  (Phase 2)

| Method | Endpoint | Access |
|--------|----------|--------|
| GET/POST | `/classes`, `/classes/{class}` (GET/PUT/DELETE) | view / manage |
| PUT | `/classes/{class}/subjects` — `{ subject_ids: [] }` | manage |
| GET/POST | `/classes/{class}/students` (roster / enroll) | view / manage |
| DELETE | `/classes/{class}/students/{student}` (unenroll) | manage |
| GET/POST | `/classes/{class}/sections`; PUT/DELETE `/sections/{section}` | view / manage |
| GET/POST | `/subjects`, `/subjects/{subject}` (GET/PUT/DELETE) | view / manage |
| GET/POST | `/teachers`, `/teachers/{teacher}` (GET/PUT/DELETE) | view / manage |
| POST/DELETE | `/teachers/{teacher}/subjects[/{subject}]` (assign) | manage |

## Attendance · Timetable  (Phase 3)

| Method | Endpoint | Access |
|--------|----------|--------|
| POST | `/classes/{class}/attendance` — `{ date, section_id?, entries:[{student_id,status,note?}] }` | education.teach |
| GET | `/classes/{class}/attendance?date=` | view |
| GET | `/classes/{class}/attendance/report?month=YYYY-MM` | view |
| GET | `/students/{student}/attendance?from=&to=` | view |
| GET | `/classes/{class}/timetable` · `/teachers/{teacher}/timetable` | view |
| POST/PUT/DELETE | `/timetables`, `/timetables/{timetable}` | manage |

Attendance status ∈ `present|absent|late|leave`; percentage counts present+late.

## Exams · Results · Assignments  (Phase 4)

| Method | Endpoint | Access |
|--------|----------|--------|
| GET/POST | `/exams`, `/exams/{exam}` (GET/PUT/DELETE) | view / manage |
| PUT | `/exams/{exam}/subjects` — papers + per-subject totals | manage |
| POST | `/exams/{exam}/publish` | manage |
| PUT | `/exams/{exam}/subjects/{subject}/marks` — `{ entries:[{student_id,marks_obtained}] }` | education.teach |
| GET | `/exams/{exam}/results` (per-student aggregate + GPA) | view |
| GET | `/students/{student}/exams/{exam}/report-card` | view |
| GET/POST | `/assignments`, `/assignments/{assignment}` (GET) | view |
| POST/PUT/DELETE | `/assignments`, `/assignments/{assignment}` (multipart `attachment`) | education.teach |
| POST | `/assignments/{assignment}/submit` (multipart) | education.self (student) |
| GET | `/assignments/{assignment}/submissions` | education.teach |
| POST | `/submissions/{submission}/grade` — `{ marks, feedback? }` | education.teach |

Grades/GPA use the Bangladesh GPA-5 scale (A+ 5.0 … F 0.0).

## Fees  (Phase 5) — all gated `education.fees`

| Method | Endpoint |
|--------|----------|
| GET/POST | `/fee-categories`, `/fee-categories/{feeCategory}` (GET/PUT/DELETE) |
| GET/POST | `/student-fees` (list / assign) |
| POST | `/student-fees/bulk` — assign a fee to a whole class |
| GET/DELETE | `/student-fees/{studentFee}` |
| POST | `/student-fees/{studentFee}/waive` |
| POST | `/student-fees/{studentFee}/payments` — `{ amount, method?, reference?, paid_at? }` → receipt |
| GET | `/student-fees/{studentFee}/payments` · `/payments/{payment}/receipt` |
| GET | `/fees/reports/collection?from=&to=` · `/fees/reports/due` · `/fees/reports/paid` |

Payment method ∈ `cash|bank|mobile|card`. Status auto-derives `pending→partial→paid`;
overpayment beyond balance is rejected.

## Dashboards · Portals · Communication  (Phase 6)

| Method | Endpoint | Access |
|--------|----------|--------|
| GET | `/dashboard` — role-aware (admin / teacher / student / parent) | any |
| GET | `/me/student` · `/me/attendance` · `/me/timetable` · `/me/results` · `/me/assignments` · `/me/fees` | education.self (student) |
| GET | `/me/children` · `/me/children/{student}/{attendance\|results\|assignments\|fees}` | education.self (parent) |
| GET/POST | `/announcements` (POST = `announcements.manage`) | any / manage |
| GET/POST | `/class-notices` (POST = `education.teach`) | any / teach |
| GET/POST | `/messages`; POST `/messages/{message}/read` | any |
| POST | `/me/devices` — register push token `{ token, platform? }` | any |

---

## Example: report card
```jsonc
// GET /api/v1/students/12/exams/3/report-card
{ "success": true, "message": "Report card generated.", "data": {
  "student": { "id": 12, "name": "Hamza", "registration_no": "REG-012" },
  "exam": { "id": 3, "name": "Final", "session": "2026", "published": true },
  "subjects": [
    { "subject": "Math", "marks_obtained": 90, "total_marks": 100, "grade": "A+", "grade_point": 5 },
    { "subject": "Science", "marks_obtained": 55, "total_marks": 100, "grade": "B", "grade_point": 3 }
  ],
  "total_obtained": 145, "total_full": 200, "percentage": 72.5, "gpa": 4, "grade": "A" } }
```

## Testing
```bash
php artisan test tests/Feature/Api      # all API feature tests
php artisan test                        # full suite (244 passing)
```
