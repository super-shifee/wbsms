<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Course;
use App\Models\Department;
use App\Models\LecturerAvailability;
use App\Models\Room;
use App\Models\ScheduleEntry;
use App\Models\ScheduleStatusHistory;
use App\Models\Section;
use App\Models\Semester;
use App\Models\User;
use App\ScheduleConflictChecker;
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

    public function store(Request $request, ScheduleConflictChecker $conflicts): RedirectResponse
    {
        $validated = $this->validateSchedule($request);

        $entry = null;
        DB::transaction(function () use ($validated, $request, $conflicts, &$entry): void {
            $this->validateDomainRules($validated);
            $candidate = $this->candidateAttributes($validated, $request->user()->id);
            $conflictingEntries = $conflicts->findConflicts($candidate);

            $candidate['status'] = $conflictingEntries->isEmpty() ? 'draft' : 'in_conflict';
            $entry = ScheduleEntry::create($candidate);
            $this->recordStatusHistory($entry, null, $candidate['status'], $conflictingEntries->isEmpty() ? 'Schedule created.' : 'Schedule created with conflicts.');
        });

        if ($entry->status === 'in_conflict') {
            return redirect()->route('dashboard.administrator.schedules.index')
                ->withErrors(['conflict' => 'The schedule was retained as an unscheduled conflict proposal and cannot be published.']);
        }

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
        return view('admin.schedules.edit', array_merge(['schedule' => $schedule], $this->formData()));
    }

    public function update(Request $request, ScheduleEntry $schedule, ScheduleConflictChecker $conflicts): RedirectResponse
    {
        $validated = $this->validateSchedule($request);

        DB::transaction(function () use ($validated, $schedule, $conflicts): void {
            $this->validateDomainRules($validated);
            $candidate = $this->candidateAttributes($validated, $schedule->created_by);
            $candidate['status'] = $conflicts->findConflicts($candidate, $schedule->id)->isEmpty() ? 'draft' : 'in_conflict';
            $candidate['published_by'] = null;
            $candidate['published_at'] = null;

            $fromStatus = $schedule->status;
            $schedule->update($candidate);
            $this->recordStatusHistory($schedule, $fromStatus, $candidate['status'], 'Schedule edited; publication metadata cleared.');
        });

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

    public function publish(Request $request, ScheduleEntry $schedule, ScheduleConflictChecker $conflicts): RedirectResponse
    {
        if ($schedule->status !== 'validated') {
            return back()->withErrors(['publish' => 'Only validated schedules can be published.']);
        }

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

    public function destroy(ScheduleEntry $schedule): RedirectResponse
    {
        if (in_array($schedule->status, ['published', 'validated', 'change_requested'], true)) {
            $fromStatus = $schedule->status;
            $schedule->update(['status' => 'archived', 'published_by' => null, 'published_at' => null]);
            $this->recordStatusHistory($schedule, $fromStatus, 'archived', 'Published or validated schedule archived instead of deleted.');

            return back()->with('status', 'Schedule archived successfully.');
        }

        $schedule->delete();

        return back()->with('status', 'Draft or conflict schedule deleted successfully.');
    }

    private function formData(): array
    {
        return [
            'departments' => Department::orderBy('name')->get(),
            'academicYears' => AcademicYear::orderBy('start_date', 'desc')->get(),
            'semesters' => Semester::with('academicYear')->orderBy('start_date', 'desc')->get(),
            'courses' => Course::where('is_active', true)->with('instructors')->orderBy('title')->get(),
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

    private function validateDomainRules(array $validated): void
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

        if ($validated['type'] === 'class') {
            $courseAssigned = DB::table('course_instructors')
                ->where('course_id', $course->id)
                ->where('instructor_id', $validated['instructor_id'])
                ->exists();
            if (! $courseAssigned) {
                throw ValidationException::withMessages(['instructor_id' => 'The lecturer is not assigned to the selected course.']);
            }

            $lecturer = User::findOrFail($validated['instructor_id']);
            if (! $lecturer->is_active || $lecturer->role !== User::ROLE_INSTRUCTOR) {
                throw ValidationException::withMessages(['instructor_id' => 'Select an eligible active instructor.']);
            }

            $approvedAvailability = LecturerAvailability::where('lecturer_id', $validated['instructor_id'])
                ->where('weekday', $validated['weekday'])
                ->where('status', 'approved')
                ->where('start_time', '<=', $validated['start_time'])
                ->where('end_time', '>=', $validated['end_time'])
                ->exists();
            if (! $approvedAvailability) {
                throw ValidationException::withMessages(['weekday' => 'The lecturer has no approved availability covering this time.']);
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
