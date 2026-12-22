<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Department;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CourseController extends Controller
{
    public function index(Request $request): View
    {
        $courses = Course::query()
            ->with(['department', 'instructors'])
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

    public function create(): View
    {
        return view('admin.courses.create', $this->formData());
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->rules());
        $instructorIds = $validated['instructor_ids'] ?? [];
        unset($validated['instructor_ids']);

        DB::transaction(function () use ($validated, $instructorIds): void {
            $course = Course::create($validated);
            $course->instructors()->sync($instructorIds);
        });

        return redirect()->route('dashboard.administrator.courses.index')
            ->with('status', 'Course created successfully.');
    }

    public function edit(Course $course): View
    {
        return view('admin.courses.edit', array_merge(['course' => $course->load('instructors')], $this->formData()));
    }

    public function update(Request $request, Course $course): RedirectResponse
    {
        $validated = $request->validate($this->rules($course));
        $instructorIds = $validated['instructor_ids'] ?? [];
        unset($validated['instructor_ids']);

        DB::transaction(function () use ($validated, $instructorIds, $course): void {
            $course->update($validated);
            $course->instructors()->sync($instructorIds);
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
            $course->instructors()->detach();
            $course->delete();
        });

        return redirect()->route('dashboard.administrator.courses.index')
            ->with('status', 'Course deleted successfully.');
    }

    private function formData(): array
    {
        return [
            'departments' => Department::orderBy('name')->get(),
            'lecturers' => User::whereIn('role', [User::ROLE_INSTRUCTOR, User::ROLE_DEPARTMENT_HEAD])->where('is_active', true)->orderBy('name')->get(),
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
            'instructor_ids' => ['array'],
            'instructor_ids.*' => ['integer', 'exists:users,id'],
        ];
    }
}
