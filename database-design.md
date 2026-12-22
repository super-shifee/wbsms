# Database Design

## 1. Purpose and scope

This design covers the data needed for the Web Based Schedule Management
System for Ambo University Woliso Campus. It includes the requirements in
`requirements.md` and the additions supplied in the project brief. It is a
design document for the next implementation steps; it does not create the
Laravel project or database yet.

**Database:** MySQL 8.0.16 or later, using InnoDB and `utf8mb4`.  
**Time zone:** `Africa/Addis_Ababa`. Configure Laravel and the database
connection to use this campus time zone for schedule dates and times.

## 2. ERD

```mermaid
erDiagram
    DEPARTMENTS ||--o{ USERS : has
    DEPARTMENTS ||--o{ COURSES : owns
    DEPARTMENTS ||--o{ SECTIONS : organizes
    DEPARTMENTS o|--o{ ANNOUNCEMENTS : scopes
    ACADEMIC_YEARS ||--|{ SEMESTERS : contains
    SECTIONS ||--o{ USERS : contains_students
    COURSES ||--o{ COURSE_INSTRUCTORS : assigned
    USERS ||--o{ COURSE_INSTRUCTORS : teaches
    SEMESTERS ||--o{ SCHEDULE_ENTRIES : schedules
    COURSES ||--o{ SCHEDULE_ENTRIES : scheduled
    SECTIONS ||--o{ SCHEDULE_ENTRIES : attends
    ROOMS ||--o{ SCHEDULE_ENTRIES : hosts
    USERS o|--o{ SCHEDULE_ENTRIES : instructor
    USERS o|--o{ SCHEDULE_ENTRIES : invigilator
    USERS ||--o{ SCHEDULE_ENTRIES : creates
    USERS o|--o{ SCHEDULE_ENTRIES : publishes
    SCHEDULE_ENTRIES ||--o{ CHANGE_REQUESTS : receives
    USERS ||--o{ CHANGE_REQUESTS : requests
    USERS o|--o{ CHANGE_REQUESTS : reviews
    SCHEDULE_ENTRIES ||--o{ SCHEDULE_STATUS_HISTORY : records
    USERS o|--o{ SCHEDULE_STATUS_HISTORY : changes
    USERS ||--o{ ANNOUNCEMENTS : authors
```

`o|` means optional; `||` means one and required; `o{` means zero or many.
`course_instructors` is the many-to-many association between courses and
instructors.

## 3. Tables

All tables use an unsigned `BIGINT` auto-increment primary key unless a
different key is stated. Timestamps use `created_at` and `updated_at` unless
noted. Foreign-key deletions are `RESTRICT` by default; deactivate accounts
and retain historical scheduling data rather than cascading deletes.

### `departments`

| Column | Type | Rules |
|---|---|---|
| `id` | BIGINT | Primary key |
| `code` | VARCHAR(20) | Required, unique |
| `name` | VARCHAR(150) | Required |
| `description` | VARCHAR(500) | Optional |

### `users`

| Column | Type | Rules |
|---|---|---|
| `id` | BIGINT | Primary key |
| `department_id` | BIGINT | Nullable for administrator and student; FK to `departments.id` |
| `section_id` | BIGINT | Required for students; otherwise null; FK to `sections.id` |
| `name` | VARCHAR(150) | Required |
| `username` | VARCHAR(100) | Required, unique |
| `email` | VARCHAR(255) | Optional, unique when present |
| `password` | VARCHAR(255) | Required, Laravel-compatible password hash only |
| `role` | ENUM | `administrator`, `department_head`, `instructor`, `student` |
| `is_active` | BOOLEAN | Required, default true |
| `remember_token` | VARCHAR(100) | Optional |
| `password_changed_at` | TIMESTAMP | Optional |

No public registration is provided. An administrator creates accounts and
assigns student accounts to a section. Application validation must require a
department for department heads and instructors, and require a section for
students. A student’s department is obtained through their section. Only one
active department head per department is allowed; enforce this in a
transaction in the account-management service.

### `rooms`

| Column | Type | Rules |
|---|---|---|
| `id` | BIGINT | Primary key |
| `code` | VARCHAR(30) | Required, unique |
| `name` | VARCHAR(120) | Required |
| `capacity` | UNSIGNED SMALLINT | Required, greater than zero |
| `is_active` | BOOLEAN | Required, default true |

### `sections`

| Column | Type | Rules |
|---|---|---|
| `id` | BIGINT | Primary key |
| `department_id` | BIGINT | Required, FK to `departments.id` |
| `name` | VARCHAR(80) | Required |
| `year_of_study` | UNSIGNED TINYINT | Required, greater than zero |
| `capacity` | UNSIGNED SMALLINT | Required, greater than zero; planned section size |
| `is_active` | BOOLEAN | Required, default true |

Unique constraint: (`department_id`, `name`). The planned section capacity is
the value used for room suitability, so a room must have
`rooms.capacity >= sections.capacity`.

### `academic_years`

| Column | Type | Rules |
|---|---|---|
| `id` | BIGINT | Primary key |
| `label` | VARCHAR(40) | Required, unique; e.g. `2018 E.C.` |
| `start_date` | DATE | Required |
| `end_date` | DATE | Required, later than `start_date` |
| `is_active` | BOOLEAN | Required, default false |

At most one academic year should be active; enforce this when changing the
active year in an application transaction.

### `semesters`

| Column | Type | Rules |
|---|---|---|
| `id` | BIGINT | Primary key |
| `academic_year_id` | BIGINT | Required, FK to `academic_years.id` |
| `number` | UNSIGNED TINYINT | Required; 1 or 2 |
| `start_date` | DATE | Required |
| `end_date` | DATE | Required, later than `start_date` |
| `class_start_date` | DATE | Required; within semester start/end dates |
| `class_end_date` | DATE | Required; on or after class start date |
| `exam_period_start_date` | DATE | Required; within semester start/end dates |
| `exam_period_end_date` | DATE | Required; on or after exam period start date |

Unique constraint: (`academic_year_id`, `number`). A schedule entry belongs
to one semester and therefore to an academic year. The class period and exam
period must not overlap. Because these are inclusive calendar-date ranges,
require either `class_end_date < exam_period_start_date` or
`exam_period_end_date < class_start_date`. Both periods must be within the
semester's `start_date` and `end_date`.

### `courses`

| Column | Type | Rules |
|---|---|---|
| `id` | BIGINT | Primary key |
| `department_id` | BIGINT | Required, FK to `departments.id` |
| `code` | VARCHAR(30) | Required |
| `title` | VARCHAR(180) | Required |
| `credits` | UNSIGNED TINYINT | Required, greater than zero |
| `is_active` | BOOLEAN | Required, default true |

Unique constraint: (`department_id`, `code`).

### `course_instructors`

| Column | Type | Rules |
|---|---|---|
| `course_id` | BIGINT | FK to `courses.id` |
| `instructor_id` | BIGINT | FK to `users.id`; must be eligible assigned teaching staff |
| `created_at` | TIMESTAMP | Required |

Composite primary key: (`course_id`, `instructor_id`). This records which
teaching staff may teach each course. An active user with either the
`instructor` or `department_head` role may be assigned, regardless of the
user's own department. The head of the course's department manages the
course's teaching assignments.

### `schedule_entries`

This table stores both class and exam schedule entries. Conditional
requirements below are validated by Laravel and, where supported, MySQL
`CHECK` constraints.

| Column | Type | Rules |
|---|---|---|
| `id` | BIGINT | Primary key |
| `semester_id` | BIGINT | Required, FK to `semesters.id` |
| `course_id` | BIGINT | Required, FK to `courses.id` |
| `section_id` | BIGINT | Required, FK to `sections.id` |
| `room_id` | BIGINT | Required, FK to `rooms.id` |
| `instructor_id` | BIGINT | Nullable FK to `users.id`; required for class entries |
| `invigilator_id` | BIGINT | Nullable FK to `users.id`; required for exam entries |
| `created_by` | BIGINT | Required FK to `users.id` |
| `published_by` | BIGINT | Nullable FK to `users.id` |
| `type` | ENUM | `class`, `exam` |
| `status` | ENUM | `draft`, `in_conflict`, `validated`, `published`, `change_requested`, `archived` |
| `weekday` | UNSIGNED TINYINT | 1–7 for class entries (ISO Monday–Sunday); null for exams |
| `exam_date` | DATE | Required for exam entries; null for classes |
| `start_time` | TIME | Required |
| `end_time` | TIME | Required, later than `start_time` |
| `published_at` | TIMESTAMP | Nullable |
| `deleted_at` | TIMESTAMP | Nullable; soft-delete timestamp |

Class entries require a weekday and class instructor; exam entries require
an exam date and invigilator. These fields are mutually exclusive by type.
An exam's `instructor_id` is null; its invigilator is stored separately so
invigilator conflicts can be checked explicitly. A class weekday recurs
between the semester's `class_start_date` and `class_end_date`; an exam date
must fall inclusively within `exam_period_start_date` and
`exam_period_end_date`.

The status values describe a single schedule entry. Editing a validated,
published, or other existing entry resets it to `draft` and clears its
publication metadata. Entries in `in_conflict` are retained as unscheduled
proposals for a clear error/retry workflow; they do not reserve a room,
instructor, invigilator, or section and cannot be published. A conflicting
attempt must never be treated as a successful booking. Only conflict-free
entries can become `validated`, then `published`.

The head of the section's department manages the schedule entry, including
creating, editing, deleting eligible entries, validating, publishing, and
reviewing its change requests. Determine that department through
`schedule_entries.section_id -> sections.department_id`; do not infer entry
ownership from the course, creator, or assigned staff member. Department
heads may soft-delete entries in that department while they are drafts or
conflict proposals. Published entries must be archived rather than deleted.
Soft-deleted entries are omitted from normal reads and conflict checks;
status history remains available for audit.

### `change_requests`

| Column | Type | Rules |
|---|---|---|
| `id` | BIGINT | Primary key |
| `schedule_entry_id` | BIGINT | Required, FK to `schedule_entries.id` |
| `requested_by` | BIGINT | Required FK to `users.id`; must be assigned staff for the entry |
| `reviewed_by` | BIGINT | Nullable FK to `users.id`; department head reviewer |
| `reason` | TEXT | Required |
| `requested_changes` | JSON | Optional structured description of desired changes |
| `status` | ENUM | `pending`, `approved`, `rejected` |
| `review_note` | TEXT | Optional |
| `reviewed_at` | TIMESTAMP | Nullable |

There may be multiple historical requests for an entry but no more than one
pending request at a time. Enforce that rule by locking the schedule entry and
checking pending requests in a transaction. The requester must be the
assigned class instructor or exam invigilator; an eligible assigned staff
member may have the `instructor` or `department_head` role and may be from
any department. The head of the section's department must approve or reject.
A request changes the entry to `change_requested`;
rejection returns it to `published`, while approval moves it to `draft` for
editing and revalidation.

While a request is pending, keep the schedule's published fields unchanged.
Do not apply `requested_changes` until approval and subsequent editing.

### `schedule_status_history`

| Column | Type | Rules |
|---|---|---|
| `id` | BIGINT | Primary key |
| `schedule_entry_id` | BIGINT | Required, FK to `schedule_entries.id` |
| `changed_by` | BIGINT | Nullable FK to `users.id` (null for system action) |
| `from_status` | VARCHAR(30) | Nullable for initial status |
| `to_status` | VARCHAR(30) | Required |
| `note` | VARCHAR(500) | Optional |
| `created_at` | TIMESTAMP | Required |

Append a row for each state transition in the same transaction as the
schedule-entry update. This provides a trace of validation, publishing,
change-request decisions, edits, and archiving.

### `announcements`

| Column | Type | Rules |
|---|---|---|
| `id` | BIGINT | Primary key |
| `department_id` | BIGINT | Nullable FK to `departments.id`; null means campus-wide |
| `created_by` | BIGINT | Required FK to `users.id`; must be administrator or department head |
| `title` | VARCHAR(180) | Required |
| `body` | TEXT | Required |
| `status` | ENUM | `draft`, `published`, `archived` |
| `published_at` | TIMESTAMP | Nullable |

Administrators and department heads may create announcements. A department
head may manage announcements only for their own department; only an
administrator may create or manage a campus-wide announcement
(`department_id` null). Only published announcements are visible to end
users.

## 4. Relationships and role boundaries

- One department has many courses, sections, users, and department-scoped
  announcements.
- One academic year has two semesters; each schedule entry references one
  semester.
- One course may have several eligible instructors; one instructor may teach
  several courses. Teaching staff may be from any department, and an eligible
  assigned user may have either the instructor or department-head role.
- One schedule entry refers to one course, section, room, semester, and
  creator. Class entries have one instructor; exam entries have one
  invigilator and a date.
- The head of the section's department manages each schedule entry; its
  department is determined through the section relationship.
- A student account belongs to exactly one section. The administrator
  creates all accounts, sets roles, and assigns students to sections.
- Department scoping is enforced on the server for every department-head
  read and write, not just hidden in the interface.
- Students and instructors can read entries whose status is `published`.
  While an entry is `change_requested`, they continue to see its unchanged
  published details until the request is decided. The proposed changes and
  review notes are not exposed to them. Draft, conflict, validated, and
  archived entries are not returned to these roles.
- Passwords are stored only as Laravel password hashes. Password reset and
  password changes update the hash; plaintext passwords are never stored.

## 5. Conflict, capacity, and concurrency rules

Intervals use half-open semantics: `[start_time, end_time)`. Thus an entry
conflicts only when `existing.start_time < proposed.end_time` and
`existing.end_time > proposed.start_time`; two consecutive entries such as
09:00–10:00 and 10:00–11:00 are allowed.

Before an entry is validated or published, check every active (non-`in_conflict`)
entry in the same semester:

- **Class:** same weekday and overlapping times conflict for a shared room,
  instructor, or section.
- **Exam:** same exam date and overlapping times conflict for a shared room,
  invigilator, or section.
- **Room size:** reject a proposed entry when `room.capacity <
  section.capacity`.
- **Instructor assignment:** the class instructor must be assigned to the
  course in `course_instructors`; the exam invigilator must be explicitly
  assigned to the exam entry. Either assignee must be active and have the
  `instructor` or `department_head` role. Their department does not have to
  match the course or section department.
- **Semester periods:** class occurrences must fall within the semester's
  class period. An exam date must fall within the semester's exam period.

Run conflict checks and writes in a database transaction, excluding
soft-deleted entries. To prevent two simultaneous requests from both passing
an empty-result conflict query, lock
the relevant `semesters` row with `SELECT ... FOR UPDATE` before checking
conflicts and hold that lock through the write. All schedule create, edit,
validate, publish, and approval paths must follow this protocol. This
serializes schedule mutations within one semester while allowing independent
semesters to proceed in parallel. Recheck conflicts on edits, validation,
publication, and deletion; do not rely on a UI-only check. If an edit moves an
entry between semesters, lock both semester rows in ascending ID order before
checking or writing.

An exam invigilator is checked as a schedulable staff resource on the same
exam date. A class recurrence is compared by semester and weekday; it is not
compared to an exam date because the recurrence has no specific calendar
date. A `change_requested` entry continues reserving the resources in its
currently published details until the request is decided. A rejected request
returns those same details to `published`; an approved request moves the
entry to `draft` for editing and revalidation.

## 6. Important indexes and constraints

Create indexes for:

- Unique: `departments.code`, `users.username`, `users.email` (allow null),
  `rooms.code`, `academic_years.label`.
- Unique: `sections(department_id, name)`,
  `courses(department_id, code)`,
  `semesters(academic_year_id, number)`,
  `course_instructors(course_id, instructor_id)`.
- Lookup: `users(role, department_id, is_active)`,
  `users(section_id, role)`,
  `schedule_entries(semester_id, type, status, weekday, start_time, end_time)`,
  `schedule_entries(semester_id, type, status, exam_date, start_time, end_time)`,
  `schedule_entries(room_id, semester_id)`,
  `schedule_entries(instructor_id, semester_id)`,
  `schedule_entries(invigilator_id, semester_id, exam_date)`,
  `schedule_entries(section_id, semester_id)`,
  `change_requests(schedule_entry_id, status)`,
  `announcements(status, published_at, department_id)`,
  `schedule_status_history(schedule_entry_id, created_at)`.

MySQL does not provide a simple declarative exclusion constraint for
overlapping time ranges. The transaction lock and conflict queries above
are therefore part of the database correctness design, not an optional UI
feature. Use InnoDB foreign keys and MySQL `CHECK` constraints for basic
field rules (positive capacities, valid weekday/semester number, end after
start, semester period containment and non-overlap, and type-specific date
fields); duplicate important checks in
Laravel validation to return understandable messages.

## 7. Decisions and items to confirm

- Use `Africa/Addis_Ababa` as the application and database connection time
  zone.
- Section capacity is the planned enrollment used to prevent undersized-room
  assignments; it is maintained by the administrator.
- Semester values are numbered 1 and 2, matching the requirements without
  assuming local semester names.
- Schedule conflict proposals can be stored in `in_conflict`, but they do
  not reserve resources and cannot be published.
- Administrators and department heads may create announcements scoped to a
  department. Only administrators may create campus-wide announcements.
- Historical records are retained; accounts and rooms are deactivated rather
  than deleted.

## 8. Verification checklist for implementation

The database/migration and service tests in later steps should verify:

1. A student cannot be saved without exactly one section; non-students cannot
   be assigned a student section.
2. A department head cannot read or modify another department's data.
3. Back-to-back bookings are accepted; actual overlapping room, instructor,
   invigilator, or section bookings are rejected within the proper semester
   or exam date.
4. An undersized room is rejected.
5. Two concurrent saves for the same conflicting resource cannot both
   succeed.
6. Editing resets an entry to draft, and students/instructors only see
   published entries plus unchanged published details for entries with a
   pending change request.
7. Change-request approval/rejection produces the required entry state and
   status history.
8. Cross-department instructors can be assigned to courses, and an assigned
   instructor or department head can teach or invigilate; unassigned or
   inactive staff cannot.
9. A department head can manage schedule entries only when the section is in
   that head's department, regardless of the course, creator, or assigned
   staff member.
10. Semester class and exam periods are contained in the semester, do not
    overlap, and exam dates fall inside the exam period.
11. Department heads can create only department-scoped announcements;
    administrators can create department-scoped and campus-wide announcements.
