<?php

namespace App\Http\Controllers\Admin;

use App\AutomaticScheduleGenerator;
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
use App\Services\ScheduleCommunication;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ScheduleGenerationController extends Controller
{
    public function create(): View
    {
        $courses = Course::query()
            ->where('is_active', true)
            ->with([
                'instructors' => fn ($query) => $query->where('role', User::ROLE_INSTRUCTOR)->where('is_active', true),
                'offerings' => fn ($query) => $query->where('is_active', true),
            ])
            ->orderBy('title')
            ->get();
        $lecturers = User::query()->where('role', User::ROLE_INSTRUCTOR)->where('is_active', true)->orderBy('name')->get();
        $approvedAvailabilityMap = LecturerAvailability::query()
            ->where('status', 'approved')
            ->get(['lecturer_id', 'weekday', 'start_time', 'end_time'])
            ->groupBy('lecturer_id')
            ->map(fn ($periods) => $periods->map(fn (LecturerAvailability $period) => [
                'weekday' => (int) $period->weekday,
                'start_time' => substr((string) $period->start_time, 0, 5),
                'end_time' => substr((string) $period->end_time, 0, 5),
            ])->values()->all())
            ->all();

        return view('admin.schedule-generation.create', [
            'academicYears' => AcademicYear::orderBy('start_date', 'desc')->get(),
            'departments' => Department::orderBy('name')->get(),
            'semesters' => Semester::with('academicYear')->orderBy('start_date', 'desc')->get(),
            'sections' => Section::query()->where('is_active', true)->with('department')->orderBy('department_id')->orderBy('year_of_study')->orderBy('name')->get(),
            'studentYears' => range(1, 8),
            'courses' => $courses,
            'lecturers' => $lecturers,
            'rooms' => Room::query()->where('is_active', true)->orderBy('capacity')->orderBy('name')->get(),
            'courseInstructorMap' => $courses->mapWithKeys(fn (Course $course) => [(string) $course->id => $course->instructors->pluck('id')->map(fn ($id) => (int) $id)->all()])->all(),
            'courseOfferingMap' => $courses->mapWithKeys(fn (Course $course) => [(string) $course->id => $course->offerings->map(fn ($offering) => ['semester_id' => (int) $offering->semester_id, 'year_of_study' => (int) $offering->year_of_study])->all()])->all(),
            'approvedAvailabilityMap' => $approvedAvailabilityMap,
        ]);
    }

    public function generate(Request $request, AutomaticScheduleGenerator $generator, ScheduleCommunication $communication): RedirectResponse
    {
        $validated = $request->validate([
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'semester_id' => ['required', 'integer', 'exists:semesters,id'],
            'department_id' => ['required', 'integer', 'exists:departments,id'],
            'type' => ['required', 'in:class'],
            'student_year' => ['required', 'integer', 'between:1,8'],
            'section_id' => ['required', 'integer', 'exists:sections,id'],
            'course_id' => ['required', 'integer', 'exists:courses,id'],
            'instructor_id' => ['required', 'integer', 'exists:users,id'],
            'room_id' => ['required', 'integer', 'exists:rooms,id'],
            'weekday' => ['required', 'integer', 'between:1,7'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
        ], [
            'end_time.after' => 'End Time must be later than Start Time.',
        ]);

        $semester = Semester::findOrFail($validated['semester_id']);
        if ((string) $semester->academic_year_id !== (string) $validated['academic_year_id']) {
            throw ValidationException::withMessages(['semester_id' => 'The semester must belong to the selected academic year.']);
        }

        $section = Section::query()
            ->whereKey($validated['section_id'])
            ->where('department_id', $validated['department_id'])
            ->where('year_of_study', $validated['student_year'])
            ->where('is_active', true)
            ->first();
        if (! $section) {
            throw ValidationException::withMessages(['section_id' => 'Select an active section matching the selected department and student year.']);
        }

        $course = Course::query()
            ->whereKey($validated['course_id'])
            ->where('department_id', $validated['department_id'])
            ->where('is_active', true)
            ->first();
        if (! $course) {
            throw ValidationException::withMessages(['course_id' => 'Select an active course in the selected department.']);
        }
        if (! CourseOffering::query()->where('course_id', $course->id)->where('semester_id', $validated['semester_id'])->where('year_of_study', $validated['student_year'])->where('is_active', true)->exists()) {
            throw ValidationException::withMessages(['course_id' => 'This course is not offered for the selected semester and student year. Update the course offering first.']);
        }

        $lecturer = User::query()
            ->whereKey($validated['instructor_id'])
            ->where('role', User::ROLE_INSTRUCTOR)
            ->where('department_id', $validated['department_id'])
            ->where('is_active', true)
            ->first();
        if (! $lecturer || ! $course->instructors()->whereKey($lecturer->id)->exists()) {
            throw ValidationException::withMessages(['instructor_id' => 'Select an active lecturer assigned to this course in the selected department.']);
        }

        $room = Room::query()->whereKey($validated['room_id'])->where('is_active', true)->first();
        if (! $room || $room->capacity < $section->capacity) {
            throw ValidationException::withMessages(['room_id' => 'Select an active room large enough for the planned section capacity.']);
        }

        $preview = $generator->generate([
            'semester_id' => $validated['semester_id'],
            'department_id' => $validated['department_id'],
            'student_years' => [(int) $validated['student_year']],
            'section_ids' => [(int) $validated['section_id']],
            'course_ids' => [(int) $validated['course_id']],
            'instructor_id' => (int) $validated['instructor_id'],
            'room_id' => (int) $validated['room_id'],
            'preferred_weekdays' => [(int) $validated['weekday']],
            'start_time' => $validated['start_time'],
            'end_time' => $validated['end_time'],
        ]);

        $preview['config'] = $validated;
        if (empty($preview['scheduled'])) {
            $details = collect($preview['unscheduled'] ?? [])
                ->map(fn (array $item) => $item['course_code'].' / '.$item['section_name'].': '.$item['reason'])
                ->implode(' ');
            $message = $details !== ''
                ? 'No complete timetable can be generated. '.$details
                : 'No active courses match the selected department and sections.';
            throw ValidationException::withMessages(['generation' => $message]);
        }
        if (! empty($preview['unscheduled'])) {
            $details = collect($preview['unscheduled'])
                ->map(fn (array $item) => $item['course_code'].' / '.$item['section_name'].': '.$item['reason'])
                ->implode(' ');
            throw ValidationException::withMessages(['generation' => 'The timetable is incomplete and was not published. '.$details]);
        }

        $request->session()->put('schedule_generation_preview', $preview);

        return $this->persistPreview($request, true, $communication);
    }

    public function preview(Request $request): View|RedirectResponse
    {
        $preview = $request->session()->get('schedule_generation_preview');
        if (! is_array($preview)) {
            return redirect()->route('dashboard.administrator.schedule-generation.create')
                ->withErrors(['generation' => 'Generate a timetable before opening the preview.']);
        }

        return view('admin.schedule-generation.preview', [
            'preview' => $preview,
            'rooms' => Room::where('is_active', true)->orderBy('name')->get(),
            'lecturers' => User::where('role', User::ROLE_INSTRUCTOR)->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function updatePreview(Request $request, int $index): RedirectResponse
    {
        $preview = $request->session()->get('schedule_generation_preview');
        if (! is_array($preview) || ! isset($preview['scheduled'][$index])) {
            abort(404);
        }

        $validated = $request->validate([
            'room_id' => ['required', 'integer', 'exists:rooms,id'],
            'instructor_id' => ['required', 'integer', 'exists:users,id'],
            'weekday' => ['required', 'integer', 'between:1,7'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
        ]);

        $candidate = [
            ...$preview['scheduled'][$index],
            ...$validated,
            'validation_status' => 'Valid',
        ];

        $section = Section::findOrFail($candidate['section_id']);
        $course = Course::findOrFail($candidate['course_id']);
        $room = Room::findOrFail($validated['room_id']);
        $lecturer = User::findOrFail($validated['instructor_id']);

        if (! $room->is_active || $room->capacity < $section->capacity) {
            throw ValidationException::withMessages(['room_id' => 'The selected room is inactive or lacks enough capacity.']);
        }

        if ($lecturer->role !== User::ROLE_INSTRUCTOR || ! $lecturer->is_active) {
            throw ValidationException::withMessages(['instructor_id' => 'Select an eligible active instructor.']);
        }
        if ((int) $lecturer->department_id !== (int) $course->department_id) {
            throw ValidationException::withMessages(['instructor_id' => 'The lecturer must belong to the selected course department.']);
        }

        $courseAssigned = DB::table('course_instructors')
            ->where('course_id', $course->id)
            ->where('instructor_id', $lecturer->id)
            ->exists();
        if (! $courseAssigned) {
            throw ValidationException::withMessages(['instructor_id' => 'The lecturer is not assigned to the selected course.']);
        }

        $availability = LecturerAvailability::where('lecturer_id', $lecturer->id)
            ->where('weekday', $validated['weekday'])
            ->where('status', 'approved')
            ->where('start_time', '<=', $validated['start_time'])
            ->where('end_time', '>=', $validated['end_time'])
            ->exists();
        if (! $availability) {
            throw ValidationException::withMessages(['weekday' => 'The lecturer has no approved availability covering this day and time.']);
        }

        foreach ($preview['scheduled'] as $otherIndex => $other) {
            if ($otherIndex === $index) {
                continue;
            }
            if ((int) $other['weekday'] !== (int) $validated['weekday']) {
                continue;
            }
            if ($validated['start_time'] >= $other['end_time'] || $validated['end_time'] <= $other['start_time']) {
                continue;
            }
            if ((int) $other['instructor_id'] === (int) $lecturer->id || (int) $other['room_id'] === (int) $room->id || (int) $other['section_id'] === (int) $section->id) {
                throw ValidationException::withMessages(['generation' => 'The edited assignment conflicts with another generated schedule.']);
            }
        }

        $preview['scheduled'][$index] = $candidate;
        $preview['scheduled'][$index]['room_name'] = $room->name;
        $preview['scheduled'][$index]['lecturer_name'] = $lecturer->name;

        $request->session()->put('schedule_generation_preview', $preview);

        return back()->with('status', 'Generated schedule assignment updated in the preview.');
    }

    public function discard(Request $request): RedirectResponse
    {
        $request->session()->forget('schedule_generation_preview');

        return redirect()->route('dashboard.administrator.schedule-generation.create')
            ->with('status', 'Generated draft discarded.');
    }

    public function saveDraft(Request $request): RedirectResponse
    {
        return $this->persistPreview($request, false);
    }

    public function publish(Request $request, ScheduleCommunication $communication): RedirectResponse
    {
        return $this->persistPreview($request, true, $communication);
    }

    private function persistPreview(Request $request, bool $publish, ?ScheduleCommunication $communication = null): RedirectResponse
    {
        $preview = $request->session()->get('schedule_generation_preview');
        if (! is_array($preview) || empty($preview['scheduled'])) {
            return back()->withErrors(['generation' => 'No valid generated schedules are available to save.']);
        }

        if ($publish && ! empty($preview['unscheduled'])) {
            return back()->withErrors(['generation' => 'This timetable is incomplete. Resolve every unscheduled course and section before publishing.']);
        }

        $savedIds = [];

        DB::transaction(function () use ($preview, $publish, $request, $communication, &$savedIds): void {
            $semesterIds = collect($preview['scheduled'])->pluck('semester_id')->unique()->sort()->values();
            Semester::query()->whereIn('id', $semesterIds)->orderBy('id')->lockForUpdate()->get();

            foreach ($preview['scheduled'] as $candidate) {
                $duplicate = ScheduleEntry::query()
                    ->where('semester_id', $candidate['semester_id'])
                    ->where('course_id', $candidate['course_id'])
                    ->where('section_id', $candidate['section_id'])
                    ->where('type', 'class')
                    ->whereIn('status', ['draft', 'validated', 'published', 'change_requested'])
                    ->exists();
                if ($duplicate) {
                    throw ValidationException::withMessages(['generation' => 'A schedule already exists for one of these courses and sections in the selected semester. Review the existing schedule before generating again.']);
                }

                $section = Section::query()->findOrFail($candidate['section_id']);
                $course = Course::query()->findOrFail($candidate['course_id']);
                $room = Room::query()->findOrFail($candidate['room_id']);
                $lecturer = User::query()->findOrFail($candidate['instructor_id']);
                $validAssignment = $section->is_active
                    && $course->is_active
                    && CourseOffering::query()->where('course_id', $course->id)->where('semester_id', $candidate['semester_id'])->where('year_of_study', $section->year_of_study)->where('is_active', true)->exists()
                    && (int) $section->department_id === (int) $course->department_id
                    && $room->is_active
                    && $room->capacity >= $section->capacity
                    && $lecturer->is_active
                    && $lecturer->role === User::ROLE_INSTRUCTOR
                    && (int) $lecturer->department_id === (int) $course->department_id
                    && DB::table('course_instructors')->where('course_id', $course->id)->where('instructor_id', $lecturer->id)->exists()
                    && LecturerAvailability::query()
                        ->where('lecturer_id', $lecturer->id)
                        ->where('weekday', $candidate['weekday'])
                        ->where('status', 'approved')
                        ->where('start_time', '<=', $candidate['start_time'])
                        ->where('end_time', '>=', $candidate['end_time'])
                        ->exists();
                if (! $validAssignment) {
                    throw ValidationException::withMessages(['generation' => 'A generated assignment no longer has an active matching section, course, lecturer, approved availability, or sufficiently large active room. Regenerate the preview.']);
                }

                $attributes = [
                    'semester_id' => $candidate['semester_id'],
                    'course_id' => $candidate['course_id'],
                    'section_id' => $candidate['section_id'],
                    'room_id' => $candidate['room_id'],
                    'instructor_id' => $candidate['instructor_id'],
                    'invigilator_id' => null,
                    'created_by' => $request->user()->id,
                    'published_by' => $publish ? $request->user()->id : null,
                    'type' => 'class',
                    'status' => $publish ? 'published' : 'draft',
                    'weekday' => $candidate['weekday'],
                    'exam_date' => null,
                    'start_time' => $candidate['start_time'],
                    'end_time' => $candidate['end_time'],
                    'published_at' => $publish ? now() : null,
                ];

                $conflicts = ScheduleEntry::query()
                    ->where('semester_id', $attributes['semester_id'])
                    ->whereIn('status', ['draft', 'validated', 'published', 'change_requested'])
                    ->where('type', 'class')
                    ->where('weekday', $attributes['weekday'])
                    ->where('start_time', '<', $attributes['end_time'])
                    ->where('end_time', '>', $attributes['start_time'])
                    ->where(function ($query) use ($attributes): void {
                        $query->where('room_id', $attributes['room_id'])
                            ->orWhere('section_id', $attributes['section_id'])
                            ->orWhere('instructor_id', $attributes['instructor_id']);
                    })
                    ->exists();

                if ($conflicts) {
                    throw ValidationException::withMessages(['generation' => 'A generated assignment conflicts with an existing schedule.']);
                }

                $entry = ScheduleEntry::create($attributes);
                ScheduleStatusHistory::create([
                    'schedule_entry_id' => $entry->id,
                    'changed_by' => $request->user()->id,
                    'from_status' => null,
                    'to_status' => $entry->status,
                    'note' => $publish ? 'Published automatic schedule generation.' : 'Saved automatic schedule generation draft.',
                ]);
                $savedIds[] = $entry->id;
            }

            if ($publish && $communication !== null) {
                ScheduleEntry::query()->whereIn('id', $savedIds)->with(['course', 'section', 'room', 'instructor'])->orderBy('id')->get()
                    ->each(fn (ScheduleEntry $schedule) => $communication->notifySchedule(
                        $schedule,
                        $request->user(),
                        'timetable_published',
                        'New timetable published',
                        'A new timetable has been published. Review the schedule details and your current timetable.',
                    ));
            }
        });

        $request->session()->forget('schedule_generation_preview');

        $scheduleFilters = [
            'semester_id' => $preview['config']['semester_id'] ?? null,
            'status' => $publish ? 'published' : 'draft',
        ];

        return redirect()->route('dashboard.administrator.schedules.index', $scheduleFilters)
            ->with('status', $publish
                ? count($savedIds).' generated '.(count($savedIds) === 1 ? 'schedule' : 'schedules').' published successfully.'
                : count($savedIds).' generated '.(count($savedIds) === 1 ? 'schedule' : 'schedules').' saved as draft.');
    }
}
