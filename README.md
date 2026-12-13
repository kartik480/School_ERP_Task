# Attendance Correction Workflow (multi-school ERP demo)

Teachers request corrections to submitted attendance; principals approve or reject them. Fictional data only.

**Why this stack:** Laravel 12 gives Policies, Form Requests, Eloquent and migrations out of the box; MySQL/InnoDB gives row locks (`SELECT … FOR UPDATE`), CHECK constraints, generated columns, composite foreign keys and triggers, so the integrity rules live in the database too. Blade + Tailwind keeps pages server-rendered; the only JS is ~10 lines (confirm prompt, disable submit after click).

## Setup

Needs PHP 8.2+, Composer, Node, and a MySQL 8 server (create two empty databases first).

```powershell
mysql -uroot -e "CREATE DATABASE school_erp; CREATE DATABASE school_erp_test;"
composer install
copy .env.example .env          # then set DB_USERNAME / DB_PASSWORD
php artisan key:generate
php artisan migrate
php artisan db:seed
npm install
npm run build
php artisan serve               # http://127.0.0.1:8000
```

Tests (one command; uses the `school_erp_test` database and **truncates it**):

```powershell
php artisan test
```

`ATTENDANCE_CORRECTION_WINDOW_DAYS` (default 30) sets how old an entry may be and still be corrected.

## Sample accounts (all use password `demo-password-123`, defined in `database/seeders/DatabaseSeeder.php`)

| School | Role | Email | Classes |
|---|---|---|---|
| Maple Grove Academy | Principal | principal@maple.test | all |
| Maple Grove Academy | Teacher | tom@maple.test | 5A, 5B (not 6A) |
| Maple Grove Academy | Teacher | tara@maple.test | 6A |
| Riverside School | Principal | principal@riverside.test | all |
| Riverside School | Teacher | rita@riverside.test | 7A, 7B (nobody teaches 8A) |

The seeder throws when `APP_ENV=production` and never prints the password.

## Data model

`schools` → `users` (role TEACHER/PRINCIPAL), `classes`, `teacher_class_assignments`, `students`, `attendance_entries` (unique student+date), `correction_requests`, `decision_audits`.

Enforced in the database (migration `2026_01_01_000000_create_attendance_tables.php`):
- Every child table has `school_id` and references parents by composite FK `(id, school_id)`, so cross-school links fail. Request→entry is also tied by `(id, class_id)`.
- One PENDING request per entry: stored generated column `pending_key = IF(status='PENDING', attendance_entry_id, NULL)` with a UNIQUE index.
- CHECKs: `original_status <> proposed_status`, reason length 5–500, status values, "decided_* set iff not pending", and on audits "approved ⇒ final = proposed, rejected ⇒ final = original".
- `decision_audits`: UNIQUE(correction_request_id), RESTRICT foreign keys (no cascades), and `BEFORE UPDATE` / `BEFORE DELETE` triggers that raise an error. (`TRUNCATE`/`DROP` are not blocked by triggers; restrict those via DB grants in a real deployment.)

## Permission checks (server-side)

- `role:TEACHER` / `role:PRINCIPAL` route middleware, run before route-model binding → wrong role gets 403.
- `AttendanceEntryPolicy::requestCorrection`: teacher + same school + assigned to the entry's class. `CorrectionRequestPolicy::decide`: principal + same school. Used by Form Requests and re-checked inside the decision service on the locked row.
- List queries are scoped by `school_id` (and assigned classes for teachers); filter ids from the client only narrow results, they never widen them. `school_id`, `class_id`, `requested_by` are always taken from the server, never from input.
- Unknown id → 404. An id that exists in another school → 403 (as specified); this does reveal that the id exists, but no data.
- Correction window: entries older than the window are refused (validation error, and the button is hidden).

## Concurrency

`CorrectionDecisionService::decide` runs one transaction: lock the request row `FOR UPDATE` → authorize → if not PENDING throw 409 → lock the attendance row and require it still equals `original_status` (otherwise the decision is blocked with an error and nothing changes) → update request → update attendance (approval only) → insert audit. Any failure rolls everything back; deadlocks retry up to 3 times. The first decision wins; later ones see a non-pending row. The UNIQUE audit key is a second guard. A test runs two real connections (one in a separate PHP process) competing for the same request.

## Trade-offs / limits

- Developed and tested against MariaDB 10.4 (the MySQL-compatible server available here); the SQL used (CHECK, stored generated column, composite FKs, `SIGNAL` triggers) is also valid on MySQL 8.0.16+, but **I did not run the suite on MySQL 8 itself**.
- The confirm step is a JS `confirm()` plus a collapsed "Reject…" panel; without JS the Approve button submits immediately.
- Rate limit: 5 failed logins per email+IP per minute (cache-backed).
- Not built: password reset, user management, editing attendance outside the correction flow, notifications, pagination of the decision history (latest 8 shown), browser/visual accessibility audit, and automated UI tests (only server-rendered response assertions).
- `APP_DEBUG` must be `false` outside local development so error pages never show traces or DB details; custom pages exist for 403, 404, 409, 419 (session expired), 429 and 500.
