# Project Progress

## Current step

**Step 3 — Administrator-managed users, departments, and rooms: complete; awaiting approval**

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
- Added administrator-only users, departments, and rooms management with
  add/edit/search workflows. Added user password reset, user and room
  activation/deactivation, role-conditional department and section assignment,
  and one-active-department-head enforcement.
- Applied a shared horizontal-header visual system across administrator,
  department-head, instructor, and student pages, with responsive navigation,
  university branding, role identification, consistent cards, and table styling.
- Updated the shared navigation to support a desktop horizontal menu and a
  responsive collapsible hamburger menu on smaller screens. Mobile links close
  the menu automatically after navigation and active pages use a lighter blue.- Implemented lecturer availability review, manual schedule creation and
  management, publish/unpublish, conflict detection, lecturer/student timetable
  views, change-request decisions with database notifications, and schedule reports.
## Validation

- `php artisan migrate:fresh --force` — passed on the isolated MySQL 8.4.9
  instance.
- `php artisan db:seed --force` — passed; seeded local sample accounts.
- `php artisan test --compact` — 14 tests passed, 129 assertions.
- `php artisan view:cache` — passed; all Blade templates compiled.
- Schedule workflow feature tests passed for availability, schedule creation,
  publication, lecturer/student timetables, change requests, reports, and role denial.
- Section-department mismatch tests pass, and a complete schedule workflow test
  saves and publishes a valid schedule in the isolated test database.
- Live HTTP schedule creation passed using 2026/2027, Semester I, Year 1,
  SAMPLE Year 1 Section A, SAMPLE Instructor, and CS-101. Schedule entry 1 was
  saved as draft for Monday 09:00–10:30.
- Live Economics schedule creation passed using Year 2, ECON-201,
  Economics Lecturer, CS-101, and Tuesday 09:00–10:30. Schedule entry 2 was
  saved as draft. Equal start/end times are rejected with a clear validation
  message.
- Live 2027/2028 Summer Economics schedule creation passed using Thursday
  14:00–15:30 in CS-101. Schedule entry 3 was saved as draft. Room filtering
  now hides classrooms below the 35-seat section capacity.
- Added Economics Year 4 Section A with capacity 35 and updated Economics
  Lecturer Tuesday availability to 08:00–17:00. Live 2026/2027 Semester I
  schedule entry 4 was saved successfully for Year 4, ECON-201, Tuesday
  11:00–12:00, and CS-101.
- Academic-year and semester setup was verified on the live database: 3 academic
  years and 9 semesters loaded in the Create Schedule dropdowns.
- Laravel Pint on changed PHP files — passed.
- Focused administrator management tests — 5 tests passed, 32 assertions.
- HTTP check — sample administrator logged in to the correct dashboard and
  logged out successfully.

## Next

- Await user approval before Step 4.
- Step 4 will begin from the approved database-design scope and proceed to the
  next schedule-management feature.

## Decisions recorded

- The isolated MySQL instance uses port `3307` to avoid touching any existing
  XAMPP database service.
- Added live academic-year records for 2025/2026, 2026/2027, and 2027/2028.
- Added Semester I, Semester II, and Summer for each academic year. 2026/2027
  is active. The setup is idempotent and rerunning the seeder preserves records.
- Added live approved availability for SAMPLE Instructor on Monday 08:00–12:00
  and Wednesday 13:00–17:00.
- Implemented administrator-only automatic schedule generation with preview,
  unscheduled reporting, regenerate/discard, preview editing, draft save,
  publication, conflict checks, and schedule status history.
- Economics Lecturer has approved Tuesday 08:00–12:00 and Thursday
  13:00–17:00 availability.
- Added Economics Year 2 Section A, course ECON-201 Microeconomics II,
  Economics Lecturer, and approved Tuesday/Thursday availability. The live
  Economics setup is repeatable and does not duplicate records.
- Added live classroom CS-101, “Computer Science Lecture Hall,” capacity 40,
  active=true.
- Fixed Create Schedule section/department filtering. Section options now filter
  by department and student year, semester options filter by academic year, and
  server validation verifies the selected section relationship and section year.
- Verified the live SAMPLE Computer Science section relationship. The SAMPLE
  Year 1 Section A correctly belongs to SAMPLE Computer Science.
- PHP, Composer, MySQL binaries, MySQL data, and the MySQL root credential
  are stored outside the project under the current Windows user profile.
- Schedule migrations use MySQL 8 check constraints and preserve the table
  relationships and indexes documented in `database-design.md`.
- Sample accounts can only be seeded in local or testing environments.
- Bootstrap 5 is linked for the initial login and dashboard UI; later steps
  will build out the full interface.
- Departments have no `is_active` column in `database-design.md`, so department
  records are managed by add/edit/search without a deactivation state. Users
  and rooms use their designed `is_active` fields.

## Not started

- Self-service password change for non-administrator roles.
- Courses, schedule workflows, announcements, search/reports, full test
  coverage, backup, and deployment.
