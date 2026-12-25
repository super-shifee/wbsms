<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Department;
use App\Models\Section;
use App\Models\User;
use App\Services\ScheduleCommunication;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AnnouncementController extends Controller
{
    public function index(): View
    {
        $announcements = Announcement::query()
            ->with(['creator', 'department', 'course', 'section'])
            ->latest()
            ->paginate(20);

        return view('admin.announcements.index', compact('announcements'));
    }

    public function create(): View
    {
        return view('admin.announcements.create', [
            'departments' => Department::query()->orderBy('name')->get(),
            'sections' => Section::query()->with('department')->orderBy('name')->get(),
            'studentYears' => Section::query()->distinct()->orderBy('year_of_study')->pluck('year_of_study'),
        ]);
    }

    public function store(Request $request, ScheduleCommunication $communication): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'body' => ['required', 'string', 'max:5000'],
            'audience_type' => ['required', Rule::in(['all', 'selected'])],
            'department_ids' => ['nullable', 'array'],
            'department_ids.*' => ['integer', 'distinct', 'exists:departments,id'],
            'student_years' => ['nullable', 'array'],
            'student_years.*' => ['integer', 'distinct', 'between:1,8'],
            'section_ids' => ['nullable', 'array'],
            'section_ids.*' => ['integer', 'distinct', 'exists:sections,id'],
        ]);

        $departmentIds = $validated['department_ids'] ?? [];
        $studentYears = $validated['student_years'] ?? [];
        $sectionIds = $validated['section_ids'] ?? [];

        if ($validated['audience_type'] === 'selected'
            && $departmentIds === []
            && $studentYears === []
            && $sectionIds === []) {
            throw ValidationException::withMessages([
                'audience_type' => 'Select at least one department, student year, or section.',
            ]);
        }

        $audience = [
            'all' => $validated['audience_type'] === 'all',
            'department_ids' => $validated['audience_type'] === 'all' ? [] : $departmentIds,
            'student_years' => $validated['audience_type'] === 'all' ? [] : $studentYears,
            'section_ids' => $validated['audience_type'] === 'all' ? [] : $sectionIds,
        ];
        $students = User::query()
            ->where('role', User::ROLE_STUDENT)
            ->where('is_active', true)
            ->when($audience['department_ids'] !== [], fn ($query) => $query->whereHas(
                'section',
                fn ($section) => $section->whereIn('department_id', $audience['department_ids']),
            ))
            ->when($audience['student_years'] !== [], fn ($query) => $query->whereHas(
                'section',
                fn ($section) => $section->whereIn('year_of_study', $audience['student_years']),
            ))
            ->when($audience['section_ids'] !== [], fn ($query) => $query->whereIn('section_id', $audience['section_ids']));

        $communication->createAndNotify([
            'department_id' => count($departmentIds) === 1 ? $departmentIds[0] : null,
            'created_by' => $request->user()->id,
            'title' => $validated['title'],
            'body' => $validated['body'],
            'category' => 'schedule_announcement',
            'audience' => $audience,
            'status' => 'published',
            'published_at' => now(),
        ], $students);

        return redirect()->route('dashboard.administrator.announcements.index')
            ->with('status', 'Schedule announcement published and sent to the selected students.');
    }

    public function archive(Announcement $announcement): RedirectResponse
    {
        if ($announcement->status !== 'published') {
            return back()->withErrors(['announcement' => 'Only published announcements can be archived.']);
        }

        $announcement->update(['status' => 'archived']);

        return back()->with('status', 'Schedule announcement archived.');
    }
}
