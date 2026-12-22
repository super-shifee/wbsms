<?php

namespace App\Http\Controllers\Admin;

use App\AutomaticScheduleGenerator;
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
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ScheduleGenerationController extends Controller
{
    public function create(): View
    {
        return view('admin.schedule-generation.create', [
            'academicYears' => AcademicYear::orderBy('start_date', 'desc')->get(),
            'departments' => Department::orderBy('name')->get(),
            'semesters' => Semester::with('academicYear')->orderBy('start_date', 'desc')->get(),
        ]);
    }

    public function generate(Request $request, AutomaticScheduleGenerator $generator): RedirectResponse
    {
        $validated = $request->validate([
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'semester_id' => ['required', 'integer', 'exists:semesters,id'],
            'department_id' => ['required', 'integer', 'exists:departments,id'],
            'student_years' => ['required', 'array', 'min:1'],
            'student_years.*' => ['integer', 'between:1,8'],
            'section_ids' => ['nullable', 'array'],
            'section_ids.*' => ['integer', 'exists:sections,id'],
            'preferred_weekdays' => ['nullable', 'array'],
            'preferred_weekdays.*' => ['integer', 'between:1,7'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
        ]);

        $semester = Semester::findOrFail($validated['semester_id']);
        if ((string) $semester->academic_year_id !== (string) $validated['academic_year_id']) {
            throw ValidationException::withMessages(['semester_id' => 'The semester must belong to the selected academic year.']);
        }

        $preview = $generator->generate([
            ...$validated,
            'section_ids' => $validated['section_ids'] ?? [],
            'preferred_weekdays' => $validated['preferred_weekdays'] ?? [],
        ]);

        $preview['config'] = $validated;
        $request->session()->put('schedule_generation_preview', $preview);

        return redirect()->route('dashboard.administrator.schedule-generation.preview');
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

    public function publish(Request $request): RedirectResponse
    {
        return $this->persistPreview($request, true);
    }

    private function persistPreview(Request $request, bool $publish): RedirectResponse
    {
        $preview = $request->session()->get('schedule_generation_preview');
        if (! is_array($preview) || empty($preview['scheduled'])) {
            return back()->withErrors(['generation' => 'No valid generated schedules are available to save.']);
        }

        $savedIds = [];

        DB::transaction(function () use ($preview, $publish, $request, &$savedIds): void {
            foreach ($preview['scheduled'] as $candidate) {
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
        });

        $request->session()->forget('schedule_generation_preview');

        return redirect()->route('dashboard.administrator.schedules.index')
            ->with('status', $publish
                ? count($savedIds).' generated schedules published successfully.'
                : count($savedIds).' generated schedules saved as draft.');
    }
}
