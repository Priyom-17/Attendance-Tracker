# Attendance Tracker — engineering status

## Repository baseline

- Repository: `Priyom-17/Attendance-Tracker`
- Working branch: `agent/phase-1-stabilization`
- Default branch: `main` (left unchanged)
- Backend: Laravel 8, PHP, Sanctum, Eloquent, MySQL, Google API Client
- Frontend: React 18, Vite 6, React Router, Tailwind CSS, Google OAuth

## Implemented in this development branch

### Build and repository automation
- Added GitHub Actions CI for Laravel migrations/tests and the React production build.
- Added a centralized frontend API client using `VITE_API_BASE_URL`.
- Added frontend and backend environment examples.
- Restored standard Laravel web route loading and middleware groups.
- Added a minimal API health response at `GET /`.

### Database and authentication
- Added the missing `google_id` and `avatar` user columns through a forward migration.
- Added those fields to the User model's mass-assignable attributes.
- Corrected rollback behavior for the users and courses migrations.
- Registered Laravel authentication and session service providers.
- Google ID-token authentication now requires a verified email, preserves existing account roles, avoids overwriting passwords on every sign-in, and rejects conflicting Google/local account links.
- New Google-authenticated accounts receive the default `student` role.
- Added a CLI-only, confirmation-protected command to bootstrap the first administrator from an existing verified Google account.
- Private API routes use Sanctum authentication and role middleware.
- Personal access tokens expire after seven days, and sign-out revokes the current token.

### API authorization and business logic
- Restricted the user directory and role management to administrators.
- Restricted user profile reads to the account owner or an administrator.
- Added instructor ownership checks for course and session operations.
- Added race-safe enrollment and attendance creation with database-level composite unique constraints; the migration checks for existing duplicates and aborts without deleting data.
- Added frontend role-aware route guards for student, instructor, and administrator areas.
- Replaced the permissive wildcard CORS override with configurable allowed origins.
- Derived student identity from the authenticated Sanctum principal when joining a course or marking attendance.
- Implemented previously empty course update and delete operations.
- Added the missing course creation service method.
- Corrected the exception handler so HTTP errors retain their real status codes and exception traces are not returned unconditionally.

### Frontend integration
- Routed frontend API requests through the shared API client so bearer tokens are attached consistently.
- Made the API base URL configurable through `VITE_API_BASE_URL`.
- Made the Google OAuth Web Client ID configurable through `VITE_GOOGLE_CLIENT_ID`.
- Updated sign-out to revoke the current API token before clearing local session state.

## Verification status

<badge>Latest successful CI run</badge>

- Laravel backend tests: **18 passed**
- Frontend production build: **passed**
- Database migrations: **passed**
- Full migration rollback and rebuild: **passed**

The CI workflow runs on pushes to the working branch pattern and on pull requests targeting `main`.

## Remaining work

1. Review any duplicate-data preflight failure before deployment; the migration refuses to delete or silently reconcile existing rows.
2. Review frontend loading, validation, empty, and error states and complete responsive UI verification.
3. Review bulk mark updates for transaction safety and further validate attendance/report calculations.
4. Confirm the Google Cloud OAuth client is still accessible and configure matching frontend/backend client IDs using [GOOGLE_OAUTH_SETUP.md](GOOGLE_OAUTH_SETUP.md).
5. Decide how the manually entered external Student ID should be verified. Attendance is tied to the authenticated enrollment, but the separate report label is still supplied by the student and is not checked against a trusted profile field.
6. Add an instructor access-request workflow if desired; student sign-up now links to the actual Google sign-in, while instructor access is admin-provisioned.
7. Run a manual end-to-end test with real development credentials and a clean MySQL database.
8. Select a deployment target, configure production environment values, and prepare a rollback plan.
9. Complete screenshots, architecture notes, and a truthful technical contribution summary after runtime verification.

## Safety and release rules

- All work remains on `agent/phase-1-stabilization`; `main` is not modified.
- Never commit real OAuth secrets, database passwords, access tokens, or production environment files.
- Never run destructive migrations against production without a verified backup and explicit approval.
- A successful build and automated test suite do not replace a manual end-to-end test.
- Do not claim production readiness or deployment until those steps have been performed and verified.
