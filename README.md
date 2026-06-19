# AIU Student Management System

A university student-management system providing a modern experience where
students select courses, supervisors review academic validity, and the Head of
Department grants approval. This is a monorepo containing both applications.

## Repositories

| Folder | What it is | Stack |
| --- | --- | --- |
| [`dashboard/`](./dashboard) | Web client (UI) | Nuxt 4, Vue 3, Nuxt UI v4, Tailwind v4 |
| [`students-api/`](./students-api) | REST/JSON API | Laravel 13, Sanctum, PostgreSQL 17, PHP 8.3 |

See each folder's own `README.md` for setup, stack details, and structure.

## Quick start

Run the two apps in separate terminals.

**Backend** (`students-api/`):

```bash
composer install
cp .env.example .env && php artisan key:generate
# configure PostgreSQL in .env, then:
php artisan migrate --seed
php artisan serve          # http://localhost:8000
```

**Frontend** (`dashboard/`):

```bash
pnpm install
pnpm dev                   # http://localhost:3000
```

The frontend talks to the API at `http://localhost:8000/api` by default
(override with `NUXT_PUBLIC_API_BASE`).

## Sign in

One login page at `/login` for everyone:

- **Staff / admin** — email or username
- **Students** — username, email, or student number

## Architecture

```text
Browser ──▶ Nuxt dashboard (:3000) ──HTTP/JSON──▶ Laravel API (:8000) ──▶ PostgreSQL 17
```

Authentication is a unified Laravel Sanctum token flow for both staff users and
students. Core domains: students, staff/users with roles, courses and
per-semester course sections, and the student → supervisor enrollment-approval
workflow.
