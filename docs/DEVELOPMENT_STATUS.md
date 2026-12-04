# Attendance Tracker — development status

## Project objective

Stabilize and complete the existing Laravel 8 API and React/Vite application without replacing the existing product or removing working workflows.

## Current repository baseline

- Backend: Laravel 8, Sanctum, Socialite/Google token verification, Eloquent.
- Frontend: React 18, Vite 6, React Router, Google OAuth.
- Database: relational schema represented by Laravel migrations.
- Existing product areas: Google sign-in, student/instructor/admin portals, courses, enrollments, sessions, attendance, reports, and marks.

## Confirmed high-priority findings

1. Most API routes in `api-backend/routes/api.php` are not inside authenticated route groups. Only token validation uses `auth:sanctum`.
2. User listing and user-detail endpoints expose account data without visible authorization.
3. Course creation trusts a client-supplied instructor ID; joining a course trusts a client-supplied student ID.
4. Admin role changes are not protected by an admin authorization check.
5. Attendance marking trusts a client-supplied student ID and manually supplied student identifier.
6. Course update/delete controller methods are empty, while the frontend exposes these operations.
7. `CourseController::store()` calls `CourseService::store()`, but that method is absent.
8. Google sign-in currently creates a token, but role assignment and existing-account linking need a security review.
9. The frontend hardcodes the API URL to localhost and stores authorization state in localStorage.
10. The test suite currently contains only framework/example tests; there are no meaningful feature tests for authorization or attendance workflows.
11. The courses migration has an incorrect rollback implementation; enrollment and attendance tables lack database-level duplicate prevention.
12. No GitHub Actions workflow currently exists.

## Delivery sequence

### Phase 1 — Stabilization and safety
- Add continuous integration for the existing backend and frontend.
- Establish repeatable setup and test instructions.
- Inventory routes, models, migrations, frontend API calls, and role workflows.
- Preserve `main`; work only on a dedicated development branch.

### Phase 2 — Authentication and authorization
- Define an explicit role/permission matrix.
- Protect all private API routes server-side.
- Derive user identity from the authenticated principal, never from trusted client-supplied IDs.
- Restrict administrator and instructor actions by role and resource ownership.
- Review Google token validation and account linking.
- Add negative tests for unauthenticated and cross-role access.

### Phase 3 — Data integrity and business logic
- Implement missing course service methods and update/delete operations.
- Add safe duplicate-enrollment and duplicate-attendance constraints.
- Correct migration rollback behavior using new forward migrations where appropriate.
- Validate session lifecycle, mark ranges, and attendance calculations.
- Use transactions for multi-record operations.

### Phase 4 — Frontend integration and UX
- Centralize API base URL configuration using environment variables.
- Reconcile frontend authentication state with server validation.
- Protect student and instructor routes as well as administrator routes.
- Improve loading, empty, validation, and error states.
- Preserve the existing visual identity and workflows.

### Phase 5 — Verification
- Add backend feature tests and frontend checks.
- Run CI on every pull request.
- Test migrations from a clean database.
- Perform a manual end-to-end walkthrough with test accounts.

### Phase 6 — Deployment and portfolio
- Document environment variables without committing secrets.
- Select hosting and database providers.
- Deploy staging first, then production.
- Add architecture, setup, API, screenshots, and contribution documentation.

## Safety rules

- Never commit real credentials, OAuth secrets, database passwords, or production tokens.
- Never run destructive migrations against a real database without a backup and explicit approval.
- Never deploy or merge to `main` without review.
- Keep changes small and reviewable; do not rewrite the application wholesale.
- Report tests as passed only when CI or a reproducible local run confirms them.

## Current status

This document records a source-level audit and intended plan. Runtime builds, database migration tests, and end-to-end tests have not yet been executed.
