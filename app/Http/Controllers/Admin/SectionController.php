<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Section;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SectionController extends Controller
{
    public function index(Request $request): View
    {
        $sections = Section::query()
            ->with('department')
            ->withCount('students')
            ->when($request->string('search')->toString(), function ($query, string $search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhereHas('department', fn ($department) => $department->where('name', 'like', "%{$search}%"));
                });
            })
            ->when($request->integer('department_id'), fn ($query, $id) => $query->where('department_id', $id))
            ->when($request->has('status'), function ($query) use ($request): void {
                if ($request->string('status')->toString() === 'active') {
                    $query->where('is_active', true);
                }
                if ($request->string('status')->toString() === 'inactive') {
                    $query->where('is_active', false);
                }
            })
            ->orderBy('department_id')->orderBy('year_of_study')->orderBy('name')
            ->paginate(20)->withQueryString();

        return view('admin.sections.index', [
            'sections' => $sections,
            'departments' => Department::query()->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.sections.create', [
            'section' => null,
            'departments' => Department::query()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Section::create($request->validate($this->rules()));

        return redirect()->route('dashboard.administrator.sections.index')->with('status', 'Section created successfully.');
    }

    public function edit(Section $section): View
    {
        return view('admin.sections.edit', [
            'section' => $section,
            'departments' => Department::query()->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Section $section): RedirectResponse
    {
        $section->update($request->validate($this->rules($section)));

        return redirect()->route('dashboard.administrator.sections.index')->with('status', 'Section updated successfully.');
    }

    public function activate(Section $section): RedirectResponse
    {
        $section->update(['is_active' => true]);

        return back()->with('status', 'Section activated successfully.');
    }

    public function deactivate(Section $section): RedirectResponse
    {
        $section->update(['is_active' => false]);

        return back()->with('status', 'Section deactivated. Students and schedules remain attached for history.');
    }

    private function rules(?Section $section = null): array
    {
        return [
            'department_id' => ['required', 'integer', 'exists:departments,id'],
            'name' => ['required', 'string', 'max:80', Rule::unique('sections', 'name')->where(fn ($query) => $query->where('department_id', request('department_id')))->ignore($section)],
            'year_of_study' => ['required', 'integer', 'between:1,8'],
            'capacity' => ['required', 'integer', 'min:1', 'max:65535'],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
