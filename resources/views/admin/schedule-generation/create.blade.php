@extends('layouts.app')

@section('title', 'Generate Schedule · '.config('app.name'))

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-10">
            <h1 class="h3 mb-3">Generate Schedule</h1>
            @include('admin.partials.errors')
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <form method="POST" action="{{ route('dashboard.administrator.schedule-generation.generate') }}">
                        @csrf
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" for="academic_year_id">Academic Year</label>
                                <select id="academic_year_id" class="form-select" name="academic_year_id" required>
                                    <option value="">Select academic year</option>
                                    @foreach($academicYears as $academicYear)
                                        <option value="{{ $academicYear->id }}" @selected(old('academic_year_id') == $academicYear->id)>{{ $academicYear->label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="semester_id">Semester</label>
                                <select id="semester_id" class="form-select" name="semester_id" required>
                                    <option value="">Select semester</option>
                                    @foreach($semesters as $semester)
                                        <option value="{{ $semester->id }}" data-academic-year-id="{{ $semester->academic_year_id }}" @selected(old('semester_id') == $semester->id)>{{ $semester->name ?: 'Semester '.$semester->number }} — {{ $semester->academicYear?->label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="department_id">Department</label>
                                <select id="department_id" class="form-select" name="department_id" required>
                                    <option value="">Select department</option>
                                    @foreach($departments as $department)
                                        <option value="{{ $department->id }}" @selected(old('department_id') == $department->id)>{{ $department->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="student_years">Student Years</label>
                                <select id="student_years" class="form-select" name="student_years[]" multiple size="8" required>
                                    @for($year=1;$year<=8;$year++)
                                        <option value="{{ $year }}" @selected(in_array((string) $year, old('student_years', []), true))>Year {{ $year }}</option>
                                    @endfor
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="preferred_weekdays">Preferred Teaching Days</label>
                                <select id="preferred_weekdays" class="form-select" name="preferred_weekdays[]" multiple size="7">
                                    @foreach([1=>'Monday',2=>'Tuesday',3=>'Wednesday',4=>'Thursday',5=>'Friday',6=>'Saturday',7=>'Sunday'] as $number=>$day)
                                        <option value="{{ $number }}" @selected(in_array((string) $number, old('preferred_weekdays', ['1','2','3','4','5']), true))>{{ $day }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" for="start_time">Available from</label>
                                <input id="start_time" class="form-control" name="start_time" type="time" value="{{ old('start_time', '08:00') }}" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" for="end_time">Available until</label>
                                <input id="end_time" class="form-control" name="end_time" type="time" value="{{ old('end_time', '17:00') }}" required>
                            </div>
                        </div>
                        <div class="d-flex gap-2 mt-4">
                            <button class="btn btn-primary" type="submit">Generate Preview</button>
                            <a class="btn btn-outline-secondary" href="{{ route('dashboard.administrator.schedules.index') }}">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const academicYear = document.getElementById('academic_year_id');
            const semester = document.getElementById('semester_id');
            if (!academicYear || !semester) return;

            const options = Array.from(semester.options);
            function filterSemesters() {
                const selectedYear = academicYear.value;
                const selectedSemester = semester.value;
                let found = false;
                options.forEach(function (option) {
                    if (!option.value) { option.hidden = false; return; }
                    option.hidden = option.dataset.academicYearId !== selectedYear;
                    if (!option.hidden && option.value === selectedSemester) found = true;
                });
                if (!found) semester.value = '';
            }
            academicYear.addEventListener('change', filterSemesters);
            filterSemesters();
        });
    </script>
@endsection
