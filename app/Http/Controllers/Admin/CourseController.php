<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Department;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CourseController extends Controller
{
    public function index(Request $request): View
    {
        $courses = Course::query()
            ->with(['department', 'instructors', 'offerings.semester.academicYear'])
            ->when($request->string('search')->toString(), function ($query, string $search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('code', 'like', "%{$search}%")
                        ->orWhere('title', 'like', "%{$search}%");
                });
            })
            ->orderBy('title')
            ->paginate(20)
            ->withQueryString();

        return view('admin.courses.index', compact('courses'));
    }

    public function create(Request $request): View
    {
        $departmentId = $request->integer('department_id') ?: (int) old('department_id') ?: null;

        return view('admin.courses.create', $this->formData($departmentId));
    }

    public function instructors(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'department_id' => ['required', 'integer', 'exists:departments,id'],
        ]);

        return response()->json(
            User::query()
                ->where('role', User::ROLE_INSTRUCTOR)
                ->where('is_active', true)
                ->where('department_id', $validated['department_id'])
                ->orderBy('name')
                ->get(['id', 'name']),
        );
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->rules(), $this->messages());
        $instructorIds = $validated['instructor_ids'] ?? [];
        $offerings = $this->normalizeOfferings($validated['offerings'] ?? []);
        unset($validated['instructor_ids'], $validated['offerings']);

        DB::transaction(function () use ($validated, $instructorIds, $offerings): void {
            $course = Course::create($validated);
            $course->instructors()->sync($instructorIds);
            $course->offerings()->createMany($offerings);
        });

        return redirect()->route('dashboard.administrator.courses.index')
            ->with('status', 'Course created successfully.');
    }

    public function edit(Request $request, Course $course): View
    {
        $departmentId = $request->integer('department_id') ?: (int) old('department_id') ?: $course->department_id;

        return view('admin.courses.edit', array_merge(
            ['course' => $course->load('instructors', 'offerings')],
            $this->formData($departmentId),
        ));
    }

    public function update(Request $request, Course $course): RedirectResponse
    {
        $validated = $request->validate($this->rules($course), $this->messages());
        $instructorIds = $validated['instructor_ids'] ?? [];
        $offerings = $this->normalizeOfferings($validated['offerings'] ?? []);
        unset($validated['instructor_ids'], $validated['offerings']);

        DB::transaction(function () use ($validated, $instructorIds, $offerings, $course): void {
            $this->assertExistingSchedulesKeepOfferings($course, $offerings);
            $course->update($validated);
            $course->instructors()->sync($instructorIds);
            $course->offerings()->delete();
            $course->offerings()->createMany($offerings);
        });

        return redirect()->route('dashboard.administrator.courses.index')
            ->with('status', 'Course updated successfully.');
    }

    public function destroy(Course $course): RedirectResponse
    {
        $hasScheduleEntries = DB::table('schedule_entries')
            ->where('course_id', $course->id)
            ->exists();

        if ($hasScheduleEntries) {
            return back()->withErrors([
                'course' => 'This course cannot be deleted because it has schedule entries. Deactivate it instead.',
            ]);
        }

        DB::transaction(function () use ($course): void {
            $course->offerings()->delete();
            $course->instructors()->detach();
            $course->delete();
        });

        return redirect()->route('dashboard.administrator.courses.index')
            ->with('status', 'Course deleted successfully.');
    }

    private function formData(?int $departmentId = null): array
    {
        return [
            'departments' => Department::orderBy('name')->get(),
            'lecturers' => User::query()
                ->where('role', User::ROLE_INSTRUCTOR)
                ->where('is_active', true)
                ->when($departmentId, fn ($query) => $query->where('department_id', $departmentId))
                ->orderBy('name')
                ->get(),
            'semesters' => Semester::query()->with('academicYear')->orderByDesc('start_date')->get(),
        ];
    }

    private function normalizeOfferings(array $values): array
    {
        $offerings = [];
        foreach ($values as $value) {
            [$semesterId, $year] = array_map('intval', explode(':', $value, 2));
            if (! Semester::query()->whereKey($semesterId)->exists()) {
                throw ValidationException::withMessages(['offerings' => 'Choose an existing semester and student year.']);
            }
            $offerings[] = ['semester_id' => $semesterId, 'year_of_study' => $year, 'is_active' => true];
        }

        return $offerings;
    }

    private function assertExistingSchedulesKeepOfferings(Course $course, array $offerings): void
    {
        $submitted = collect($offerings)->map(fn (array $offering) => $offering['semester_id'].':'.$offering['year_of_study'])->all();
        $usedOfferings = DB::table('schedule_entries')
            ->join('sections', 'sections.id', '=', 'schedule_entries.section_id')
            ->where('schedule_entries.course_id', $course->id)
            ->select('schedule_entries.semester_id', 'sections.year_of_study')
            ->distinct()->get();
        foreach ($usedOfferings as $used) {
            if (! in_array($used->semester_id.':'.$used->year_of_study, $submitted, true)) {
                throw ValidationException::withMessages(['offerings' => 'Keep every semester and student year that already has a schedule for this course.']);
            }
        }
    }

    private function messages(): array
    {
        return [
            'instructor_ids.required_if' => 'Select at least one active instructor from the selected course department.',
            'instructor_ids.array' => 'Select valid instructors from the selected course department.',
            'instructor_ids.min' => 'Select at least one active instructor from the selected course department.',
            'instructor_ids.*.integer' => 'Each selected instructor must be a valid account ID.',
            'instructor_ids.*.distinct' => 'An instructor cannot be assigned more than once.',
            'instructor_ids.*.exists' => 'Instructor ID :value is invalid, inactive, or does not belong to the selected course department.',
        ];
    }

    private function rules(?Course $course = null): array
    {
        return [
            'department_id' => ['required', 'integer', 'exists:departments,id'],
            'code' => ['required', 'string', 'max:30', Rule::unique('courses', 'code')->ignore($course?->id)->where(fn ($query) => $query->where('department_id', request('department_id')))],
            'title' => ['required', 'string', 'max:180'],
            'credits' => ['required', 'integer', 'min:1'],
            'is_active' => ['required', 'boolean'],
            'offerings' => ['required_if:is_active,1', 'array', 'min:1'],
            'offerings.*' => ['required', 'string', 'distinct', 'regex:/^[1-9][0-9]*:[1-8]$/'],
            'instructor_ids' => ['required_if:is_active,1', 'array', 'min:1'],
            'instructor_ids.*' => [
                'integer',
                'distinct',
                Rule::exists('users', 'id')->where(fn ($query) => $query
                    ->where('role', User::ROLE_INSTRUCTOR)
                    ->where('is_active', true)
                    ->where('department_id', request()->integer('department_id'))),
            ],
        ];
    }
}
