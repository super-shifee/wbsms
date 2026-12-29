<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Semester;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SemesterController extends Controller
{
    public function index(Request $request): View
    {
        $semesters = Semester::query()->with('academicYear')->withCount('schedules')
            ->when($request->integer('academic_year_id'), fn ($query, $id) => $query->where('academic_year_id', $id))
            ->when($request->string('search')->toString(), function ($query, string $search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhereHas('academicYear', fn ($year) => $year->where('label', 'like', "%{$search}%"));
                });
            })
            ->orderByDesc('start_date')->paginate(20)->withQueryString();

        return view('admin.semesters.index', [
            'semesters' => $semesters,
            'academicYears' => AcademicYear::query()->orderByDesc('start_date')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.semesters.create', [
            'semester' => null,
            'academicYears' => AcademicYear::query()->orderByDesc('start_date')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $semester = Semester::create($this->validateSemester($request));

        return redirect()->route('dashboard.administrator.semesters.index')->with('status', $semester->name.' created successfully.');
    }

    public function edit(Semester $semester): View
    {
        return view('admin.semesters.edit', [
            'semester' => $semester,
            'academicYears' => AcademicYear::query()->orderByDesc('start_date')->get(),
        ]);
    }

    public function update(Request $request, Semester $semester): RedirectResponse
    {
        $semester->update($this->validateSemester($request, $semester));

        return redirect()->route('dashboard.administrator.semesters.index')->with('status', 'Semester updated successfully.');
    }

    public function destroy(Semester $semester): RedirectResponse
    {
        if ($semester->schedules()->exists()) {
            return back()->withErrors(['semester' => 'This semester has schedules and cannot be deleted.']);
        }
        if ($semester->courseOfferings()->exists()) {
            return back()->withErrors(['semester' => 'Remove course offerings for this semester before deleting it.']);
        }
        $semester->delete();

        return redirect()->route('dashboard.administrator.semesters.index')->with('status', 'Semester deleted successfully.');
    }

    private function validateSemester(Request $request, ?Semester $semester = null): array
    {
        $validated = $request->validate([
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'number' => ['required', 'integer', 'between:1,3', Rule::unique('semesters', 'number')->where(fn ($query) => $query->where('academic_year_id', $request->integer('academic_year_id')))->ignore($semester)],
            'name' => ['required', 'string', 'max:40'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
            'class_start_date' => ['required', 'date', 'after_or_equal:start_date', 'before_or_equal:end_date'],
            'class_end_date' => ['required', 'date', 'after_or_equal:class_start_date', 'before_or_equal:end_date'],
            'exam_period_start_date' => ['required', 'date', 'after_or_equal:start_date', 'before_or_equal:end_date'],
            'exam_period_end_date' => ['required', 'date', 'after_or_equal:exam_period_start_date', 'before_or_equal:end_date'],
        ]);

        $academicYear = AcademicYear::query()->findOrFail($validated['academic_year_id']);
        if (Carbon::parse($validated['start_date'])->lt($academicYear->start_date)
            || Carbon::parse($validated['end_date'])->gt($academicYear->end_date)) {
            throw ValidationException::withMessages(['start_date' => 'Semester dates must fit inside the selected academic year.']);
        }

        $classStart = Carbon::parse($validated['class_start_date']);
        $classEnd = Carbon::parse($validated['class_end_date']);
        $examStart = Carbon::parse($validated['exam_period_start_date']);
        $examEnd = Carbon::parse($validated['exam_period_end_date']);
        if ($classStart->lte($examEnd) && $examStart->lte($classEnd)) {
            throw ValidationException::withMessages(['exam_period_start_date' => 'Class dates and exam dates cannot overlap.']);
        }

        return $validated;
    }
}
