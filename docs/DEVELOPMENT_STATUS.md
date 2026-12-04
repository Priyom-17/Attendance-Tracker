# Attendance Tracker — engineering status

## Repository baseline

- Repository: `Priyom-17/Attendance-Tracker`
- Protected working branch: `agent/phase-1-stabilization`
- Production/default branch: `main` (left unchanged)
- Backend: Laravel 8, PHP, Sanctum, Eloquent, MySQL, Google API Client
- Frontend: React 18, Vite 6, React Router, Tailwind CSS, Google OAuth

## Implemented in this development branch

### Build and repository automation
- Added GitHub Actions CI for Laravel migrations/tests and the React production build.
- Added a dedicated development branch and this engineering status document.
- Added a centralized frontend API client using `VITE_API_BASE_URL`.
- Added frontend and backend environment examples.

### Database and authentication fixes
- Added the missing `google_id` and `avatar` user columns through a new forward migration.
- Added those fields to the User model's mass-assignable attributes.
- Corrected rollback behavior for the users and courses migrations.
- Registered Laravel authentication and session service providers.
- Restored standard Laravel web route loading and middleware groups.
- Added a minimal API health response at `GET /`.
- Google ID-token authentication now requires a verified email, preserves existing account roles, avoids overwriting passwords on every sign-in, and rejects conflicting Google/local account links.
- New Google-authenticated accounts receive the default `student` role.

### API security and business logic
- Protected private API routes with Sanctum authentication and role middleware.
- Restricted user directory and role management to administrators.
- Restricted user profile reads to the account owner or an administrator.
- Added instructor ownership checks for course and session operations.
- Derived student identity from the authenticated Sanctum principal when joining a course or marking attendance.
- Implemented previously empty course update and delete operations.
- Added the missing course creation service method.
- Corrected the exception handler so HTTP errors retain their real status codes and exception traces are not returned unconditionally.
- Added token revocation on sign-out and configured a seven-day personal access token lifetime.

### Automated tests
Feature tests now cover:
- Unauthenticated access to administrator endpoints.
- Role restrictions for student and administrator operations.
- User profile ownership.
- Instructor course ownership.
- Student identity spoofing during enrollment and attendance.
- Personal access token revocation on sign-out.

## Verification status

The CI run before the latest sign-out and migration-rollback additions completed successfully:
- Laravel migrations and tests: passed.
- React production build: passed.

The additional sign-out test and full migration rollback/rebuild CI step have been added since that run and still require a fresh successful CI result.

## Remaining work

1. Confirm the latest CI run, including token revocation and migration rollback/rebuild.
2. Audit and safely add database uniqueness constraints for enrollments and attendance. Existing data must be checked before any potentially destructive constraint migration.
3. Complete a frontend route-guard and error-state review.
4. Review bulk mark updates for transaction safety and validate attendance/report calculations.
5. Confirm the Google Cloud OAuth client is still accessible and configure matching frontend/backend client IDs.
6. Run a manual end-to-end test with real development credentials and a clean MySQL database.
7. Prepare a deployment target, production environment configuration, and rollback plan.
8. Complete the public README, screenshots, architecture notes, and truthful contribution summary after runtime verification.

## Safety and release rules

- All work remains on `agent/phase-1-stabilization`; `main` is not modified.
- Never commit real OAuth secrets, database passwords, access tokens, or production environment files.
- Never run destructive migrations against production without a verified backup and explicit approval.
- A successful build is not the same as a complete end-to-end test.
- Do not claim production readiness or deployment until those steps have been performed and verified.
