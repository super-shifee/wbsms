# Project Progress

## Current step

**Step 2 — Laravel setup, MySQL migrations, login, and roles: complete; awaiting approval**

## Completed

- Preserved `requirements.md` and `database-design.md`.
- Set up Laravel 13.49 with PHP 8.4.29 and Composer in the project.
- Installed an isolated MySQL 8.4.9 instance under the Windows user profile;
  XAMPP and its existing databases were not changed or used.
- Created the `ambo_schedule` and `ambo_schedule_test` databases and connected
  Laravel using a dedicated local database user. The app database password is
  kept in the ignored `.env` file.
- Added migrations for departments, sections, users, rooms, academic years,
  semesters, courses, course instructor assignments, schedule entries,
  change requests, status history, and announcements, plus Laravel's cache,
  queue, password-reset, and session tables.
- Added role-based login/logout, CSRF-protected forms, login throttling,
  active-account checks, protected dashboards for all four roles, and no
  registration route.
- Added local-only sample accounts. The sample administrator login is
  `sample_admin` / `SamplePass123!`; sample records are labelled `SAMPLE`.
- Configured the application and MySQL session to use
  `Africa/Addis_Ababa` / `+03:00`.
- Verified the migrations on MySQL, login/logout over HTTP, and feature tests
  covering each role, inactive accounts, role restrictions, and unavailable
  registration.

## Validation

- `php artisan migrate:fresh --force` — passed on the isolated MySQL 8.4.9
  instance.
- `php artisan db:seed --force` — passed; seeded local sample accounts.
- `php artisan test` — 6 tests passed, 49 assertions.
- Laravel Pint on changed PHP files — passed.
- HTTP check — sample administrator logged in to the correct dashboard and
  logged out successfully.

## Next

- Await user approval before Step 3.
- Step 3: administrator-managed users, departments, and rooms. Include
  password changes and administrator password resets with account management.

## Decisions recorded

- The isolated MySQL instance uses port `3307` to avoid touching any existing
  XAMPP database service.
- PHP, Composer, MySQL binaries, MySQL data, and the MySQL root credential
  are stored outside the project under the current Windows user profile.
- Schedule migrations use MySQL 8 check constraints and preserve the table
  relationships and indexes documented in `database-design.md`.
- Sample accounts can only be seeded in local or testing environments.
- Bootstrap 5 is linked for the initial login and dashboard UI; later steps
  will build out the full interface.

## Not started

- User/department/room management, self-service password change, and
  administrator password reset.
- Courses, schedule workflows, announcements, search/reports, full test
  coverage, backup, and deployment.
