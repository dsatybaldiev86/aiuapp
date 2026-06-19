# AIU Student Management — Dashboard (Frontend)

The web client for the AIU student management system: a single sign-in for staff
and students, student records, courses and course sections, and the
student → supervisor enrollment-approval workflow. Built with Nuxt UI on top of a
[Laravel API](https://github.com/dsatybaldiev86/students-api).

## Tech stack

| Layer | Technology | Version |
| --- | --- | --- |
| Framework | [Nuxt](https://nuxt.com) (Vue meta-framework) | ^4.4 |
| UI library | [Vue](https://vuejs.org) | ^3.5 |
| Components | [@nuxt/ui](https://ui.nuxt.com) (Reka UI) | ^4.8 |
| Styling | [Tailwind CSS](https://tailwindcss.com) | ^4.3 |
| Tables | [@tanstack/table-core](https://tanstack.com/table) | ^8.21 |
| Charts | [@unovis/vue](https://unovis.dev) | ^1.6 |
| Validation | [Zod](https://zod.dev) | ^4.4 |
| Utilities | @vueuse/core, date-fns, @internationalized/date, scule | — |
| Icons | Iconify — Lucide + Simple Icons | — |

**Tooling:** TypeScript ^6, vue-tsc (typecheck), ESLint ^10 (`@nuxt/eslint`),
**pnpm 11.5.2**, **Node.js ≥ 22.13** (developed on 22.20).

## Prerequisites

- Node.js ≥ 22.13 and pnpm 11.x
- The [students-api](https://github.com/dsatybaldiev86/students-api) backend running (default `http://localhost:8000`)

## Setup

```bash
pnpm install
```

The API base URL defaults to `http://localhost:8000/api`. To point elsewhere,
create a `.env`:

```ini
NUXT_PUBLIC_API_BASE=http://localhost:8000/api
```

## Development

```bash
pnpm dev          # dev server on http://localhost:3000
pnpm typecheck    # vue-tsc type checking
pnpm lint         # ESLint
pnpm build        # production build
pnpm preview      # preview the production build
```

## Authentication

A single sign-in page at **`/login`** for everyone:

- **Staff / admin** — email or username (e.g. `dsatybaldiev`)
- **Students** — username, email, or student number (e.g. `ajoldosheva` / `26000012`)

Tokens (Laravel Sanctum, Bearer) are stored in an `auth_token` cookie. The global
middleware redirects unauthenticated visitors to `/login`; students are confined to
their own pages, staff to the admin pages. Admins can **masquerade** as other users.

## Project structure

```text
app/
├── pages/
│   ├── login.vue              # unified sign-in
│   ├── index.vue              # admin home (stats)
│   ├── students.vue           # student records (CRUD, import, credentials)
│   ├── users.vue              # staff/user management
│   ├── courses.vue            # "Main Course" catalog (+ prerequisites)
│   ├── course-sections.vue    # per-semester offerings
│   ├── approvals.vue          # supervisor review queue (grouped per student)
│   ├── settings/             # general / semester / members / etc.
│   └── student/
│       ├── dashboard.vue      # student home (profile + notices)
│       └── sections.vue       # student course selection
├── components/                # AddModal/EditModal/DeleteModal per resource, menus
├── composables/
│   └── useAuth.ts             # unified auth (user + student principals)
├── middleware/
│   ├── auth.global.ts         # auth gate + student/staff routing
│   └── admin-only.ts          # super_admin / admin pages
├── layouts/default.vue        # sidebar shell (student-aware nav)
└── types/index.d.ts           # shared TypeScript types
```

## Key features

- **Unified dashboard** — students see the same shell with a trimmed menu (Home + Course Sections).
- **Students** — list, search, filter by department, add/edit/delete, bulk delete, Excel import + template, credential generation (welcome PDF).
- **Users** — multi-role accounts, Head-of-Department department, register form, masquerade.
- **Courses & sections** — prerequisites, whole-number credits, per-semester sections with instructor/supervisor (users), seat tracking.
- **Enrollment approvals** — students request sections → grouped per student in the supervisor's queue → single-action approve-all or reject-with-reason → student receives an approved/rejected notice (dismissible, remembered).
