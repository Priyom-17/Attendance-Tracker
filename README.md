# Attendance Tracker

A course attendance management application with separate student, instructor, and administrator workflows. The repository contains a React/Vite frontend and a Laravel API backend.

> **Project status:** under active stabilization and completion. The development branch includes CI, authentication hardening, and backend fixes. Deployment and full end-to-end verification are not yet complete.

## Architecture

| Layer | Technology |
|---|---|
| Frontend | React 18, Vite 6, React Router |
| UI | Tailwind CSS, Material UI components, Lucide/React Icons |
| Backend | Laravel 8, PHP |
| Authentication | Google ID tokens, Laravel Sanctum personal access tokens |
| Database | MySQL |
| CI | GitHub Actions |

### Repository layout

```text
Attendance-Tracker/
├── api-backend/       # Laravel API, migrations, models, services and tests
├── frontend/          # React/Vite application
├── docs/              # Engineering status and development roadmap
└── .github/workflows/ # Continuous integration
```

## Current application workflows

The existing codebase includes:
- Google sign-in and role-based student, instructor, and administrator dashboards.
- Instructor course creation and course session management.
- Student course enrollment using a course join code.
- Attendance submission for active sessions by enrolled students.
- Instructor attendance views and course-level reports.
- Student attendance summaries.
- Student marks management by instructors.
- Administrator user listing and role assignment.

The exact behavior of each workflow should be verified in a running environment before treating it as production-ready.

## API endpoints

All private endpoints require a Sanctum bearer token.

| Method | Endpoint | Access |
|---|---|---|
| POST | `/api/auth/google` | Public Google ID-token exchange |
| POST | `/api/auth/validate` | Authenticated |
| POST | `/api/auth/logout` | Authenticated |
| GET | `/api/users` | Admin |
| GET | `/api/users/{id}` | Own profile or admin |
| PUT | `/api/users/{id}/role` | Admin |
| POST | `/api/courses` | Instructor or admin |
| GET | `/api/courses/instructor/{id}` | Owning instructor or admin |
| PUT / DELETE | `/api/courses/{id}` | Owning instructor or admin |
| PUT | `/api/courses/{id}/status` | Owning instructor or admin |
| POST | `/api/sessions` | Owning instructor or admin |
| PUT | `/api/sessions/{id}/status` | Owning instructor or admin |
| GET | `/api/sessions/course/{id}` | Enrolled student, owning instructor, or admin |
| GET | `/api/sessions/{sessionId}/attendance` | Owning instructor or admin |
| GET | `/api/courses/{courseId}/attendance-report` | Owning instructor or admin |
| GET | `/api/courses/{courseId}/students-with-attendance` | Owning instructor or admin |
| POST | `/api/students/{studentId}/course/{courseId}/mark` | Owning instructor or admin |
| POST | `/api/courses/{courseId}/save-all-marks` | Owning instructor or admin |
| POST | `/api/courses/join` | Student |
| GET | `/api/courses/enrolled/{id}` | Own student account |
| POST | `/api/sessions/{sessionId}/attendance` | Enrolled student |
| GET | `/api/students/{studentId}/attendance-summary` | Own student account |

## API security

Role checks are enforced by the backend rather than relying only on frontend route visibility.

- Administrators can list users and change user roles.
- Users can read their own profile; administrators can read user profiles.
- Instructors can manage only their own courses and related sessions.
- Students can enroll and mark attendance only as the authenticated account.
- Google ID-token verification checks the verified-email claim.
- Sign-out revokes the current personal access token; tokens expire after seven days.
- CORS origins are configured through `CORS_ALLOWED_ORIGINS`; the API no longer adds a permissive wildcard origin.

New Google-authenticated users receive the `student` role. Administrator and instructor provisioning must be performed deliberately; do not grant elevated roles based on client-submitted data.

### Bootstrap the first administrator

1. Sign in once with the intended administrator's Google account so a verified user record exists.
2. From `api-backend`, run `php artisan attendance:make-admin admin@example.com`.
3. Confirm the promotion in the terminal. This is a server-console command, not a public API endpoint.
4. Sign in again; the account will receive the administrator dashboard. Administrators can then assign instructor roles through the admin interface.

## Local development

### Prerequisites

- PHP 8.1 or a compatible version supported by the Laravel dependencies
- Composer
- MySQL 8
- Node.js 20 and npm
- A Google Cloud OAuth Web Client ID for Google sign-in

### 1. Configure the backend

From PowerShell:

```powershell
cd api-backend
Copy-Item .env.example .env
composer install
php artisan key:generate
```

Edit `api-backend/.env` and configure at least:

- `APP_URL`
- `FRONTEND_URL`
- `CORS_ALLOWED_ORIGINS` (comma-separated exact frontend origins)
- `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`
- `GOOGLE_CLIENT_ID`

Create the MySQL database before running migrations.

```powershell
php artisan migrate
php artisan serve
```

The API will normally be available at `http://127.0.0.1:8000`. The root endpoint returns a minimal health response.

### 2. Configure the frontend

Open a second PowerShell window:

```powershell
cd frontend
Copy-Item .env.example .env
npm ci
```

Set the same Google OAuth Web Client ID in `frontend/.env`:

```dotenv
VITE_API_BASE_URL=http://127.0.0.1:8000
VITE_GOOGLE_CLIENT_ID=your-google-oauth-web-client-id
```

Then start the development server:

```powershell
npm run dev
```

Vite normally serves the frontend at `http://localhost:5173`.

### Google OAuth configuration

Use a Google OAuth **Web application** client. Add the local frontend origin to its authorized JavaScript origins. Configure the same client ID in the frontend and backend environment files.

The client ID is public configuration; do not commit OAuth client secrets, database passwords, or production tokens. If the old Google Cloud project is no longer accessible, create a new OAuth client and update both environment files. See [docs/GOOGLE_OAUTH_SETUP.md](docs/GOOGLE_OAUTH_SETUP.md) for the step-by-step setup.

## Testing

Backend:

```powershell
cd api-backend
php artisan test
```

Frontend production build:

```powershell
cd frontend
npm ci
npm run build
```

The latest successful CI verification recorded 16 passing Laravel tests, a successful frontend production build, successful migrations, and a successful full migration rollback/rebuild.

## Environment and deployment notes

- Keep real `.env` files out of Git.
- Set `APP_DEBUG=false` in production.
- Use a production database with backups.
- Configure production frontend origins and CORS deliberately.
- Review Sanctum token storage and expiry settings before production.
- Deploy to staging first; verify authentication, enrollment, attendance, reports, and role restrictions before production.

## Known follow-up work

- The enrollment/attendance uniqueness migration checks for existing duplicates and aborts without deleting data; review any preflight failure before deployment.
- Complete responsive UI review and loading/error states.
- Add transaction protection and further tests for bulk marks and attendance calculations.
- Decide how to validate the manually entered Student ID against a trusted profile field; attendance is linked to the authenticated enrollment, but the report label is currently user-supplied.
- Wire the presentation-only student/instructor sign-up screens to the actual Google sign-in and role-provisioning flow.
- Confirm Google Cloud access and run a manual end-to-end test with real development credentials.
- Select hosting, deploy staging, and document the release/rollback process.
- Add verified screenshots and an accurate technical contribution summary.

See [docs/DEVELOPMENT_STATUS.md](docs/DEVELOPMENT_STATUS.md) for the detailed engineering roadmap and current verification record.
