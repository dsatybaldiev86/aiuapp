# AIU Student Management — API (Backend)

REST/JSON API for the AIU student management system: students, staff/users with
roles, courses and per-semester course sections, and the
student → supervisor enrollment-approval workflow. Consumed by the
[Nuxt dashboard](https://github.com/dsatybaldiev86/students-dashboard).

## Tech stack

| Layer | Technology | Version |
| --- | --- | --- |
| Language | [PHP](https://www.php.net) | ^8.3 |
| Framework | [Laravel](https://laravel.com) | ^13.8 |
| Auth | [Laravel Sanctum](https://laravel.com/docs/sanctum) (Bearer tokens) | ^4.0 |
| ORM | Eloquent (bundled) | — |
| PDF | [barryvdh/laravel-dompdf](https://github.com/barryvdh/laravel-dompdf) | ^3.1 |
| Excel | [PhpSpreadsheet](https://phpspreadsheet.readthedocs.io) | ^5.8 |
| REPL | Laravel Tinker | ^3.0 |
| Database | [PostgreSQL](https://www.postgresql.org) | 17 |

**Tooling:** Composer 2.8, Pint (formatter), PHPUnit ^12 + Mockery + Faker (tests),
Pail (log viewer), Collision (error output).

> Note: DomPDF needs `ext-gd`. If it isn't enabled, install with
> `composer install --ignore-platform-req=ext-gd`.

## Prerequisites

- PHP ≥ 8.3 with extensions `pdo_pgsql`, `gd`
- Composer 2.x
- PostgreSQL 17 (a database and a dedicated user)

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Configure the database in `.env`:

```ini
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=students
DB_USERNAME=students_app
DB_PASSWORD=your-password
```

Then migrate and seed:

```bash
php artisan migrate --seed
php artisan serve        # http://localhost:8000
```

## Domain model

- **User** — staff/admin account; many-to-many **roles** (`super_admin`, `admin`,
  `registrar`, `head_of_department`, `instructor`, …); optional `department`
  (COM / MAT / EEAIR / IEMIT). Per-year code generator (`<yy><5 digits>`).
- **Student** — separate table; own login credentials; per-year
  `student_number` (`<yy><6 digits>`); a `supervisor_id` (the department's HoD).
- **Course** — "Main Course" catalog; self-referential prerequisites; whole-number credits.
- **CourseSection** — a course offered in a **Semester**, with instructor + supervisor
  (users), seat limits, and registered counts.
- **Enrollment** — pivot (`course_section_student`) promoted to a model; statuses
  `pending → supervisor_approved → approved` / `rejected`, plus reviewer, remarks,
  and an `acknowledged_at` for student-side notice dismissal.

Per-year sequence generators use `pg_advisory_xact_lock` for safe concurrent ID allocation.

## Authentication

A unified `POST /api/login` authenticates **either** a user (email/username) **or**
a student (username/email/student number) and returns a Sanctum token plus a
normalised principal (`kind: user | student`). `GET /api/me` resolves either token type.

## Key endpoints

| Method | Path | Purpose |
| --- | --- | --- |
| POST | `/api/login` | Unified login (user or student) |
| GET | `/api/me` · POST `/api/logout` | Current principal / revoke token |
| GET/POST/PATCH/DELETE | `/api/students` | Student records (+ `import`, `template`, `credentials`) |
| GET/POST/PATCH/DELETE | `/api/users` | User management (+ `options`, `masquerade`) |
| GET/POST/PATCH/DELETE | `/api/courses` · `/api/course-sections` | Catalog & offerings |
| GET | `/api/student/sections` | Sections + the student's status per section |
| POST/DELETE | `/api/student/sections/{section}/enroll` | Request / withdraw |
| POST | `/api/student/sections/acknowledge` | Dismiss a decision notice |
| GET | `/api/enrollments/pending?supervisor_id=` | Supervisor queue (grouped per student) |
| POST | `/api/enrollments/approve` · `/api/enrollments/reject` | Batch approve / reject (with reason) |
| GET/POST | `/api/semesters` (+ `current`, `set-current`) | Semester configuration |
| GET | `/api/roles` · `/api/nationalities` | Reference data |

## Seeded accounts

| Role | Username | Password |
| --- | --- | --- |
| Super Admin | `superadmin` | (set at seed time) |
| Head of Department — Computer Science (COM) | `dsatybaldiev` | `password` |
| Head of Department — Math (MAT) | `smatanov` | `password` |

Students are seeded with generated credentials (username = first initial + last name,
e.g. `ajoldosheva`; email `<username>@aiu.edu.kg`).

## Tests & formatting

```bash
php artisan test     # PHPUnit feature/unit tests
./vendor/bin/pint    # code style
```

> Security note: most data endpoints are currently UI-gated (open at the API layer).
> Locking endpoints behind `auth:sanctum` + role checks is a planned hardening step.
