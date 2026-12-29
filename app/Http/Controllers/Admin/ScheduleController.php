<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Course;
use App\Models\CourseOffering;
use App\Models\Department;
use App\Models\LecturerAvailability;
use App\Models\Room;
use App\Models\ScheduleEntry;
use App\Models\ScheduleStatusHistory;
use App\Models\Section;
use App\Models\Semester;
use App\Models\User;
use App\ScheduleConflictChecker;
use App\Services\ScheduleCommunication;
use App\Services\ScheduleMatcher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ScheduleController extends Controller
{
    public function index(Request $request): View
    {
        $schedules = ScheduleEntry::query()
            ->with(['semester.academicYear', 'course.department', 'section.department', 'room', 'instructor', 'invigilator'])
            ->when($request->string('status')->toString(), fn ($query, $status) => $query->where('status', $status))
            ->when($request->integer('department_id'), fn ($query, $departmentId) => $query->whereHas('section', fn ($section) => $section->where('department_id', $departmentId)))
            ->when($request->integer('course_id'), fn ($query, $courseId) => $query->where('course_id', $courseId))
            ->when($request->integer('instructor_id'), fn ($query, $instructorId) => $query->where('instructor_id', $instructorId))
            ->when($request->integer('room_id'), fn ($query, $roomId) => $query->where('room_id', $roomId))
            ->when($request->integer('weekday'), fn ($query, $weekday) => $query->where('weekday', $weekday))
            ->when($request->integer('academic_year_id'), fn ($query, $academicYearId) => $query->whereHas('semester', fn ($semester) => $semester->where('academic_year_id', $academicYearId)))
            ->when($request->integer('section_id'), fn ($query, $sectionId) => $query->where('section_id', $sectionId))
            ->when($request->integer('student_year'), fn ($query, $studentYear) => $query->whereHas('section', fn ($section) => $section->where('year_of_study', $studentYear)))
            ->when($request->integer('semester_id'), fn ($query, $semesterId) => $query->where('semester_id', $semesterId))
            ->when($request->string('search')->toString(), function ($query, string $search): void {
                $query->whereHas('course', fn ($course) => $course->where('code', 'like', "%{$search}%")
                    ->orWhere('title', 'like', "%{$search}%"));
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.schedules.index', array_merge(compact('schedules'), $this->filterData()));
    }

    public function create(): View
    {
        return view('admin.schedules.create', $this->formData());
    }

    public function store(Request $request, ScheduleConflictChecker $conflicts, ScheduleMatcher $matcher): RedirectResponse
    {
        $validated = $this->validateSchedule($request);

        $entry = null;
        DB::transaction(function () use ($validated, $request, $conflicts, $matcher, &$entry): void {
            Section::query()->whereKey($validated['section_id'])->lockForUpdate()->firstOrFail();
            $this->validateDomainRules($validated, $matcher);
            $candidate = $this->candidateAttributes($validated, $request->user()->id);
            $conflictingEntries = $conflicts->findConflicts($candidate);

            if ($conflictingEntries->isNotEmpty()) {
                $resources = collect([
                    $candidate['type'] === 'class'
                        && $conflictingEntries->contains(fn (ScheduleEntry $existing) => (int) $existing->instructor_id === (int) $candidate['instructor_id'])
                        ? 'lecturer'
                        : null,
                    $candidate['type'] === 'exam'
                        && $conflictingEntries->contains(fn (ScheduleEntry $existing) => (int) $existing->invigilator_id === (int) $candidate['invigilator_id'])
                        ? 'invigilator'
                        : null,
                    $conflictingEntries->contains(fn (ScheduleEntry $existing) => (int) $existing->room_id === (int) $candidate['room_id']) ? 'room' : null,
                    $conflictingEntries->contains(fn (ScheduleEntry $existing) => (int) $existing->section_id === (int) $candidate['section_id']) ? 'section' : null,
                ])->filter()->values();

                $message = 'The selected time conflicts with an existing '.$resources->join(', ').' booking.';
                if ($candidate['type'] === 'class') {
                    $course = Course::findOrFail($candidate['course_id']);
                    $section = Section::findOrFail($candidate['section_id']);
                    $duration = $this->durationInMinutes($candidate['start_time'], $candidate['end_time']);
                    $alternative = $matcher->findAlternative(
                        $course,
                        $section,
                        (int) $candidate['semester_id'],
                        (int) $candidate['weekday'],
                        $duration,
                    );
                    if ($alternative) {
                        $day = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'][$alternative['weekday']];
                        $message .= " Suggested match: {$day}, {$alternative['start_time']}–{$alternative['end_time']} with {$alternative['instructor_name']} in {$alternative['room_name']}. Review and select it to continue.";
                    } else {
                        $message .= ' No alternative slot with approved availability and free resources was found during 08:00–17:00.';
                    }
                }

                throw ValidationException::withMessages(['conflict' => $message]);
            }

            $candidate['status'] = 'draft';
            $entry = ScheduleEntry::create($candidate);
            $this->recordStatusHistory($entry, null, $candidate['status'], 'Schedule created.');
        });

        return redirect()->route('dashboard.administrator.schedules.index')
            ->with('status', 'Schedule created as draft.');
    }

    public function show(ScheduleEntry $schedule): View
    {
        $schedule->load(['semester.academicYear', 'course', 'section.department', 'room', 'instructor', 'invigilator', 'statusHistory.changedBy']);

        return view('admin.schedules.show', compact('schedule'));
    }

    public function edit(ScheduleEntry $schedule): View
    {
        return view('admin.schedules.edit', array_merge(['schedule' => $schedule], $this->formData($schedule)));
    }

    public function update(
        Request $request,
        ScheduleEntry $schedule,
        ScheduleConflictChecker $conflicts,
        ScheduleMatcher $matcher,
        ScheduleCommunication $communication,
    ): RedirectResponse {
        $validated = $this->validateSchedule($request);

        $fromStatus = null;
        $newStatus = null;
        DB::transaction(function () use ($validated, $schedule, $conflicts, $matcher, &$fromStatus, &$newStatus): void {
            Section::query()->whereKey($validated['section_id'])->lockForUpdate()->firstOrFail();
            $this->validateDomainRules($validated, $matcher, $schedule->id);
            $candidate = $this->candidateAttributes($validated, $schedule->created_by);
            $newStatus = $conflicts->findConflicts($candidate, $schedule->id)->isEmpty() ? 'draft' : 'in_conflict';
            $candidate['status'] = $newStatus;
            $candidate['published_by'] = null;
            $candidate['published_at'] = null;

            $fromStatus = $schedule->status;
            $schedule->update($candidate);
            $this->recordStatusHistory($schedule, $fromStatus, $newStatus, 'Schedule edited; publication metadata cleared.');
        });

        if (in_array($fromStatus, ['published', 'change_requested'], true)) {
            $schedule->loadMissing(['course', 'section', 'room']);
            $communication->notifySchedule(
                $schedule,
                $request->user(),
                'schedule_updated',
                'Published timetable updated',
                "The published schedule for {$schedule->course->code} ({$schedule->section->name}) was updated and returned to draft for review.",
            );
        }

        return redirect()->route('dashboard.administrator.schedules.index')
            ->withErrors($schedule->refresh()->status === 'in_conflict' ? ['conflict' => 'The edited schedule still conflicts and remains unscheduled.'] : [])
            ->with('status', $schedule->status === 'in_conflict' ? null : 'Schedule updated as draft.');
    }

    public function validateScheduleEntry(Request $request, ScheduleEntry $schedule, ScheduleConflictChecker $conflicts): RedirectResponse
    {
        $candidate = $schedule->only(['semester_id', 'course_id', 'section_id', 'room_id', 'instructor_id', 'invigilator_id', 'type', 'weekday', 'exam_date', 'start_time', 'end_time']);

        $conflictingEntries = $conflicts->findConflicts($candidate, $schedule->id);
        $fromStatus = $schedule->status;

        if ($conflictingEntries->isNotEmpty()) {
            $schedule->update(['status' => 'in_conflict', 'published_by' => null, 'published_at' => null]);
            $this->recordStatusHistory($schedule, $fromStatus, 'in_conflict', 'Validation found conflicts.');

            return back()->withErrors(['conflict' => 'The schedule has lecturer, room, or section conflicts and cannot be validated.']);
        }

        $schedule->update(['status' => 'validated', 'published_by' => null, 'published_at' => null]);
        $this->recordStatusHistory($schedule, $fromStatus, 'validated', 'Schedule validated without conflicts.');

        return back()->with('status', 'Schedule validated successfully.');
    }

    public function publish(
        Request $request,
        ScheduleEntry $schedule,
        ScheduleConflictChecker $conflicts,
        ScheduleMatcher $matcher,
        ScheduleCommunication $communication,
    ): RedirectResponse {
        if ($schedule->status !== 'validated') {
            return back()->withErrors(['publish' => 'Only validated schedules can be published.']);
        }

        $schedule->loadMissing(['semester', 'course', 'section']);
        $domainData = [
            'department_id' => $schedule->section->department_id,
            'academic_year_id' => $schedule->semester->academic_year_id,
            'student_year' => $schedule->section->year_of_study,
            'semester_id' => $schedule->semester_id,
            'course_id' => $schedule->course_id,
            'section_id' => $schedule->section_id,
            'room_id' => $schedule->room_id,
            'type' => $schedule->type,
            'weekday' => $schedule->weekday,
            'exam_date' => $schedule->exam_date,
            'instructor_id' => $schedule->instructor_id,
            'invigilator_id' => $schedule->invigilator_id,
            'start_time' => substr((string) $schedule->start_time, 0, 5),
            'end_time' => substr((string) $schedule->end_time, 0, 5),
        ];
        $this->validateDomainRules($domainData, $matcher, $schedule->id);

        $candidate = $schedule->only(['semester_id', 'course_id', 'section_id', 'room_id', 'instructor_id', 'invigilator_id', 'type', 'weekday', 'exam_date', 'start_time', 'end_time']);
        if ($conflicts->findConflicts($candidate, $schedule->id)->isNotEmpty()) {
            $schedule->update(['status' => 'in_conflict']);

            return back()->withErrors(['publish' => 'Publishing was blocked because a conflict exists.']);
        }

        $schedule->update([
            'status' => 'published',
            'published_by' => $request->user()->id,
            'published_at' => now(),
        ]);
        $this->recordStatusHistory($schedule, 'validated', 'published', 'Schedule published.');

        $schedule->loadMissing(['course', 'section', 'room']);
        $communication->notifySchedule(
            $schedule,
            $request->user(),
            'schedule_published',
            'New timetable published',
            "A timetable entry for {$schedule->course->code} ({$schedule->section->name}) in {$schedule->room->name} has been published.",
        );

        return back()->with('status', 'Schedule published successfully.');
    }

    public function unpublish(Request $request, ScheduleEntry $schedule): RedirectResponse
    {
        if ($schedule->status !== 'published') {
            return back()->withErrors(['publish' => 'Only published schedules can be unpublished.']);
        }

        $schedule->update([
            'status' => 'draft',
            'published_by' => null,
            'published_at' => null,
        ]);
        $this->recordStatusHistory($schedule, 'published', 'draft', 'Schedule unpublished.');

        return back()->with('status', 'Schedule unpublished successfully.');
    }

    public function cancel(
        Request $request,
        ScheduleEntry $schedule,
        ScheduleCommunication $communication,
    ): RedirectResponse {
        if (! in_array($schedule->status, ['published', 'change_requested'], true)) {
            return back()->withErrors(['cancel' => 'Only published schedules can be cancelled.']);
        }

        DB::transaction(function () use ($schedule): void {
            $fromStatus = $schedule->status;
            $schedule->update([
                'status' => 'cancelled',
                'published_by' => null,
                'published_at' => null,
            ]);
            $this->recordStatusHistory($schedule, $fromStatus, 'cancelled', 'Published schedule cancelled.');
        });

        $schedule->loadMissing(['course', 'section', 'room']);
        $communication->notifySchedule(
            $schedule,
            $request->user(),
            'schedule_cancelled',
            'Published class cancelled',
            "The published class for {$schedule->course->code} ({$schedule->section->name}) in {$schedule->room->name} has been cancelled.",
        );

        return back()->with('status', 'Published schedule cancelled and students notified.');
    }

    public function destroy(ScheduleEntry $schedule): RedirectResponse
    {
        if ($schedule->status === 'cancelled') {
            return back()->withErrors(['schedule' => 'Cancelled schedules are retained for history and cannot be deleted.']);
        }

        if (in_array($schedule->status, ['published', 'validated', 'change_requested'], true)) {
            $fromStatus = $schedule->status;
            $schedule->update(['status' => 'archived', 'published_by' => null, 'published_at' => null]);
            $this->recordStatusHistory($schedule, $fromStatus, 'archived', 'Published or validated schedule archived instead of deleted.');

            return back()->with('status', 'Schedule archived successfully.');
        }

        $schedule->delete();

        return back()->with('status', 'Draft or conflict schedule deleted successfully.');
    }

    private function formData(?ScheduleEntry $schedule = null): array
    {
        return [
            'departments' => Department::orderBy('name')->get(),
            'academicYears' => AcademicYear::orderBy('start_date', 'desc')->get(),
            'semesters' => Semester::with('academicYear')->orderBy('start_date', 'desc')->get(),
            'courses' => Course::where('is_active', true)->with(['instructors', 'offerings' => fn ($query) => $query->where('is_active', true)])->orderBy('title')->get(),
            'courseOfferingMap' => Course::where('is_active', true)->with(['offerings' => fn ($query) => $query->where('is_active', true)])->get()
                ->mapWithKeys(fn (Course $course) => [(string) $course->id => $course->offerings->map(fn ($offering) => ['semester_id' => (int) $offering->semester_id, 'year_of_study' => (int) $offering->year_of_study])->all()])->all(),
            'sections' => Section::where('is_active', true)->orderBy('name')->get(),
            'rooms' => Room::where('is_active', true)->orderBy('name')->get(),
            'lecturers' => User::query()
                ->where('role', User::ROLE_INSTRUCTOR)
                ->where('is_active', true)
                ->whereExists(function ($subquery): void {
                    $subquery->selectRaw('1')
                        ->from('lecturer_availability')
                        ->whereColumn('lecturer_availability.lecturer_id', 'users.id')
                        ->where('lecturer_availability.status', 'approved');
                })
                ->orderBy('name')
                ->get(),
            'lecturerCourseIds' => DB::table('course_instructors')
                ->get()
                ->groupBy('instructor_id')
                ->map(fn ($assignments) => $assignments->pluck('course_id')->map(fn ($id) => (string) $id)->all())
                ->all(),
            'lecturerAvailabilityMap' => LecturerAvailability::where('status', 'approved')
                ->get()
                ->groupBy('lecturer_id')
                ->map(fn ($availability) => $availability->map(fn ($entry) => [
                    'weekday' => (int) $entry->weekday,
                    'start_time' => substr((string) $entry->start_time, 0, 5),
                    'end_time' => substr((string) $entry->end_time, 0, 5),
                ])->values()->all())
                ->all(),
            'scheduleOccupancyMap' => ScheduleEntry::query()
                ->whereIn('status', ['draft', 'validated', 'published', 'change_requested'])
                ->where('type', 'class')
                ->whereNotNull('weekday')
                ->get(['id', 'semester_id', 'course_id', 'section_id', 'room_id', 'instructor_id', 'weekday', 'start_time', 'end_time'])
                ->map(fn (ScheduleEntry $entry): array => [
                    'id' => (int) $entry->id,
                    'semester_id' => (int) $entry->semester_id,
                    'course_id' => (int) $entry->course_id,
                    'section_id' => (int) $entry->section_id,
                    'room_id' => (int) $entry->room_id,
                    'instructor_id' => (int) $entry->instructor_id,
                    'weekday' => (int) $entry->weekday,
                    'start_time' => substr((string) $entry->start_time, 0, 5),
                    'end_time' => substr((string) $entry->end_time, 0, 5),
                ])->all(),
            'editingScheduleId' => $schedule?->id,
        ];
    }

    private function validateSchedule(Request $request): array
    {
        $validated = $request->validate([
            'department_id' => ['required', 'integer', 'exists:departments,id'],
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'student_year' => ['required', 'integer', 'between:1,8'],
            'semester_id' => ['required', 'integer', 'exists:semesters,id', function (string $attribute, mixed $value, \Closure $fail) use ($request): void {
                $semester = Semester::query()->whereKey($value)->first();
                if ($semester && (string) $semester->academic_year_id !== (string) $request->input('academic_year_id')) {
                    $fail('The semester must belong to the selected academic year.');
                }
            }],
            'course_id' => ['required', 'integer', 'exists:courses,id'],
            'section_id' => ['required', 'integer', 'exists:sections,id', function (string $attribute, mixed $value, \Closure $fail) use ($request): void {
                $section = Section::query()->whereKey($value)->where('is_active', true)->first();
                if (! $section) {
                    $fail('The selected section is not active.');

                    return;
                }
                if ((string) $section->department_id !== (string) $request->input('department_id')) {
                    $fail('The section must belong to the selected department.');
                }
                if ((int) $section->year_of_study !== (int) $request->input('student_year')) {
                    $fail('The student year must match the selected section.');
                }
            }],
            'room_id' => ['required', 'integer', 'exists:rooms,id'],
            'type' => ['required', Rule::in(['class', 'exam'])],
            'weekday' => ['nullable', 'integer', 'between:1,7', Rule::requiredIf($request->input('type') === 'class')],
            'exam_date' => ['nullable', 'date', Rule::requiredIf($request->input('type') === 'exam')],
            'instructor_id' => ['nullable', 'integer', 'exists:users,id', Rule::requiredIf($request->input('type') === 'class')],
            'invigilator_id' => ['nullable', 'integer', 'exists:users,id', Rule::requiredIf($request->input('type') === 'exam')],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', function (string $attribute, mixed $value, \Closure $fail) use ($request): void {
                $startTime = $request->input('start_time');
                if (is_string($startTime) && is_string($value) && $value <= $startTime) {
                    $fail('The end time must be later than the start time.');
                }
            }],
        ]);

        if ($validated['type'] === 'class') {
            $validated['exam_date'] = null;
            $validated['invigilator_id'] = null;
        } else {
            $validated['weekday'] = null;
            $validated['instructor_id'] = null;
        }

        return $validated;
    }

    private function validateDomainRules(array $validated, ScheduleMatcher $matcher, ?int $ignoreScheduleId = null): void
    {
        $section = Section::findOrFail($validated['section_id']);
        $room = Room::findOrFail($validated['room_id']);

        if ((string) $section->department_id !== (string) $validated['department_id']) {
            throw ValidationException::withMessages(['section_id' => 'The section must belong to the selected department.']);
        }
        if ((int) $section->year_of_study !== (int) $validated['student_year']) {
            throw ValidationException::withMessages(['student_year' => 'The student year must match the selected section.']);
        }

        $semester = Semester::findOrFail($validated['semester_id']);
        if ((string) $semester->academic_year_id !== (string) $validated['academic_year_id']) {
            throw ValidationException::withMessages(['semester_id' => 'The semester must belong to the selected academic year.']);
        }

        if (! $room->is_active || $room->capacity < $section->capacity) {
            throw ValidationException::withMessages(['room_id' => 'The room must be active and have enough capacity for the section.']);
        }

        $course = Course::findOrFail($validated['course_id']);
        if ((string) $course->department_id !== (string) $validated['department_id']) {
            throw ValidationException::withMessages(['course_id' => 'The course must belong to the selected department.']);
        }
        if (! $course->is_active) {
            throw ValidationException::withMessages(['course_id' => 'The selected course must be active.']);
        }
        if (! CourseOffering::query()->where('course_id', $course->id)->where('semester_id', $validated['semester_id'])->where('year_of_study', $section->year_of_study)->where('is_active', true)->exists()) {
            throw ValidationException::withMessages(['course_id' => 'The course is not offered for this semester and student year.']);
        }

        $expectedDuration = null;
        if ($validated['type'] === 'class') {
            $expectedDuration = max(60, min(180, (int) $course->credits * 30));
            $requestedDuration = $this->durationInMinutes($validated['start_time'], $validated['end_time']);
            if ($requestedDuration !== $expectedDuration) {
                throw ValidationException::withMessages([
                    'end_time' => "This course requires a {$expectedDuration}-minute class period based on its credits.",
                ]);
            }

            if ($matcher->courseAlreadyScheduled($course, $section, (int) $validated['semester_id'], $ignoreScheduleId)) {
                throw ValidationException::withMessages(['course_id' => 'This course is already scheduled for the selected section and semester.']);
            }
        }

        if ($validated['type'] === 'class') {
            $courseAssigned = DB::table('course_instructors')
                ->where('course_id', $course->id)
                ->where('instructor_id', $validated['instructor_id'])
                ->exists();
            if (! $courseAssigned) {
                throw ValidationException::withMessages(['instructor_id' => 'The lecturer is not assigned to the selected course.']);
            }

            $lecturer = User::findOrFail($validated['instructor_id']);
            if (! $lecturer->is_active || $lecturer->role !== User::ROLE_INSTRUCTOR || (int) $lecturer->department_id !== (int) $course->department_id) {
                throw ValidationException::withMessages(['instructor_id' => 'Select an active instructor from the course department.']);
            }

            $availableLecturer = $matcher->availableLecturers(
                $course,
                (int) $validated['weekday'],
                $validated['start_time'],
                $validated['end_time'],
            )->contains(fn (User $eligible): bool => (int) $eligible->id === (int) $lecturer->id);
            if (! $availableLecturer) {
                $alternative = $matcher->findAlternative(
                    $course,
                    $section,
                    (int) $validated['semester_id'],
                    (int) $validated['weekday'],
                    (int) $expectedDuration,
                    $ignoreScheduleId,
                );
                $message = 'The selected lecturer has no approved availability covering this time.';
                if ($alternative) {
                    $day = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'][$alternative['weekday']];
                    $message .= " Suggested match: {$day}, {$alternative['start_time']}–{$alternative['end_time']} with {$alternative['instructor_name']} in {$alternative['room_name']}. Review and select it to continue.";
                }

                throw ValidationException::withMessages(['weekday' => $message]);
            }

            if ($validated['weekday'] < 1 || $validated['weekday'] > 7) {
                throw ValidationException::withMessages(['weekday' => 'Select a valid weekday.']);
            }
        } else {
            $examDate = $semester->exam_period_start_date->format('Y-m-d');
            if ($validated['exam_date'] < $examDate || $validated['exam_date'] > $semester->exam_period_end_date->format('Y-m-d')) {
                throw ValidationException::withMessages(['exam_date' => 'The exam date must fall within the semester exam period.']);
            }

            $invigilator = User::findOrFail($validated['invigilator_id']);
            if (! $invigilator->is_active || ! in_array($invigilator->role, [User::ROLE_INSTRUCTOR, User::ROLE_DEPARTMENT_HEAD], true)) {
                throw ValidationException::withMessages(['invigilator_id' => 'Select an active lecturer or department head as invigilator.']);
            }
        }
    }

    private function filterData(): array
    {
        return [
            'departments' => Department::orderBy('name')->get(),
            'academicYears' => AcademicYear::orderBy('start_date', 'desc')->get(),
            'semesters' => Semester::with('academicYear')->orderBy('start_date', 'desc')->get(),
            'courses' => Course::where('is_active', true)->orderBy('title')->get(),
            'lecturers' => User::query()
                ->where('role', User::ROLE_INSTRUCTOR)
                ->where('is_active', true)
                ->whereExists(function ($subquery): void {
                    $subquery->selectRaw('1')
                        ->from('lecturer_availability')
                        ->whereColumn('lecturer_availability.lecturer_id', 'users.id')
                        ->where('lecturer_availability.status', 'approved');
                })
                ->orderBy('name')
                ->get(),
            'lecturerCourseIds' => DB::table('course_instructors')
                ->get()
                ->groupBy('instructor_id')
                ->map(fn ($assignments) => $assignments->pluck('course_id')->map(fn ($id) => (string) $id)->all())
                ->all(),
            'lecturerAvailabilityMap' => LecturerAvailability::where('status', 'approved')
                ->get()
                ->groupBy('lecturer_id')
                ->map(fn ($availability) => $availability->map(fn ($entry) => [
                    'weekday' => (int) $entry->weekday,
                    'start_time' => substr((string) $entry->start_time, 0, 5),
                    'end_time' => substr((string) $entry->end_time, 0, 5),
                ])->values()->all())
                ->all(),
            'rooms' => Room::where('is_active', true)->orderBy('name')->get(),
            'sections' => Section::where('is_active', true)->orderBy('name')->get(),
        ];
    }

    private function candidateAttributes(array $validated, int $createdBy): array
    {
        return [
            ...$validated,
            'created_by' => $createdBy,
            'published_by' => null,
            'published_at' => null,
        ];
    }

    private function durationInMinutes(string $start, string $end): int
    {
        return (int) ((strtotime($end) - strtotime($start)) / 60);
    }

    private function recordStatusHistory(ScheduleEntry $entry, ?string $fromStatus, string $toStatus, string $note): void
    {
        ScheduleStatusHistory::create([
            'schedule_entry_id' => $entry->id,
            'changed_by' => auth()->id(),
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'note' => $note,
        ]);
    }
}
