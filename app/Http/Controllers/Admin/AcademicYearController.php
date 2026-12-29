<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AcademicYearController extends Controller
{
    public function index(Request $request): View
    {
        $academicYears = AcademicYear::query()
            ->withCount('semesters')
            ->when($request->string('search')->toString(), function ($query, string $search): void {
                $query->where('label', 'like', "%{$search}%");
            })
            ->when($request->has('status'), function ($query) use ($request): void {
                if ($request->string('status')->toString() === 'active') {
                    $query->where('is_active', true);
                }
                if ($request->string('status')->toString() === 'inactive') {
                    $query->where('is_active', false);
                }
            })
            ->orderByDesc('start_date')
            ->paginate(15)
            ->withQueryString();

        return view('admin.academic-years.index', compact('academicYears'));
    }

    public function create(): View
    {
        return view('admin.academic-years.create', ['academicYear' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->rules());
        $activate = (bool) $validated['is_active'];

        DB::transaction(function () use ($validated, $activate): void {
            if ($activate) {
                AcademicYear::query()->lockForUpdate()->update(['is_active' => false]);
            }
            AcademicYear::create($validated);
        });

        return redirect()->route('dashboard.administrator.academic-years.index')->with('status', 'Academic year created successfully.');
    }

    public function edit(AcademicYear $academicYear): View
    {
        return view('admin.academic-years.edit', compact('academicYear'));
    }

    public function update(Request $request, AcademicYear $academicYear): RedirectResponse
    {
        $validated = $request->validate($this->rules($academicYear));

        if ($academicYear->semesters()->where(function ($query) use ($validated): void {
            $query->where('start_date', '<', $validated['start_date'])->orWhere('end_date', '>', $validated['end_date']);
        })->exists()) {
            throw ValidationException::withMessages(['start_date' => 'The updated academic year must contain all existing semester dates.']);
        }

        DB::transaction(function () use ($validated, $academicYear): void {
            if ($validated['is_active']) {
                AcademicYear::query()->whereKeyNot($academicYear->id)->lockForUpdate()->update(['is_active' => false]);
            }
            $academicYear->update($validated);
        });

        return redirect()->route('dashboard.administrator.academic-years.index')->with('status', 'Academic year updated successfully.');
    }

    public function activate(AcademicYear $academicYear): RedirectResponse
    {
        DB::transaction(function () use ($academicYear): void {
            AcademicYear::query()->lockForUpdate()->update(['is_active' => false]);
            $academicYear->update(['is_active' => true]);
        });

        return back()->with('status', 'Academic year activated. Other academic years were deactivated.');
    }

    public function deactivate(AcademicYear $academicYear): RedirectResponse
    {
        $academicYear->update(['is_active' => false]);

        return back()->with('status', 'Academic year deactivated.');
    }

    private function rules(?AcademicYear $academicYear = null): array
    {
        return [
            'label' => ['required', 'string', 'max:40', Rule::unique('academic_years', 'label')->ignore($academicYear)],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
